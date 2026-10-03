# Database schema

This is the schema as of migration `2026_10_01_000003_create_saved_tables`. It covers every table the app creates. The live database is SQLite at `database/database.sqlite`, and the migrations in `database/migrations/` are the source of truth. When a migration changes, update this file in the same commit.

## How to read the column tables

Each table lists two types for every column. **Laravel type** is what the migration declares, and it is what you get on MySQL or Postgres. **SQLite type** is what SQLite actually stores, taken from `sqlite_master`.

SQLite is loose about types, which matters in four places:

- It ignores lengths. `string` defaults to 255 characters in Laravel, and that limit is real on MySQL, but SQLite will accept a longer value. Validation in the controllers is what actually enforces lengths.
- It ignores `unsigned`. Negative numbers are not rejected at the database level.
- `json` columns are stored as `text`. The Eloquent models cast them to arrays, so app code never sees the raw string.
- `decimal(9, 6)` is stored as `numeric`. Coordinates come back as floats through the model casts.

Laravel turns on foreign-key enforcement for SQLite through `foreign_key_constraints` in `config/database.php`, which reads `DB_FOREIGN_KEYS` and defaults to true. So the `ON DELETE` rules below apply to anything that goes through the app, including tinker and seeders. A raw `sqlite3` shell does not enforce them unless you run `PRAGMA foreign_keys = ON;` first.

"Nullable: no" with no default means the app must supply a value on insert.

## Overview

| Table | Purpose | Rows after `migrate:fresh --seed` |
|---|---|---|
| [`colleges`](#colleges) | Florida campuses, public and private | 44 |
| [`degrees`](#degrees) | Degree programs | 32 |
| [`careers`](#careers) | Jobs the degrees lead to | 36 |
| [`college_degree`](#college_degree) | Which campuses offer which degree | 484 |
| [`career_degree`](#career_degree) | Which careers a degree leads to | 57 |
| [`high_schools`](#high_schools) | Florida high schools, used to work out a student's hometown | 111 |
| [`users`](#users) | Student accounts, profile and plan | 1 demo user |
| [`saved_colleges`](#saved_colleges) | A student's saved campuses | 4 for the demo user |
| [`saved_degrees`](#saved_degrees) | A student's saved degrees | 7 for the demo user |
| [`password_reset_tokens`](#password_reset_tokens) | Laravel password reset tokens | 0 |
| [`sessions`](#sessions) | Database session store | varies |
| [`cache`](#cache) | Database cache store | varies |
| [`cache_locks`](#cache_locks) | Cache lock store | varies |
| [`jobs`](#jobs) | Queued jobs | varies |
| [`job_batches`](#job_batches) | Queued job batches | varies |
| [`failed_jobs`](#failed_jobs) | Jobs that failed | varies |
| `migrations` | Laravel's migration log | 6 |

The first six tables are the **catalog**. `CatalogSeeder` loads them from `database/data/florida.json`, and the app treats them as read-only. `App\Support\Catalog` caches the whole catalog under the key `catalog.v1`. Reseeding clears that cache entry. If you edit catalog rows any other way, run `php artisan cache:clear` or the site will keep serving the old data.

Salary and outlook figures in `careers` are realistic placeholders, not live state wage data.

## Relationships

```mermaid
erDiagram
    colleges ||--o{ college_degree : "offers"
    degrees  ||--o{ college_degree : "offered at"
    degrees  ||--o{ career_degree  : "leads to"
    careers  ||--o{ career_degree  : "reached by"
    high_schools |o--o{ users : "attended by"
    degrees  |o--o{ users : "is plan of"
    users    ||--o{ saved_colleges : "saves"
    colleges ||--o{ saved_colleges : "saved in"
    users    ||--o{ saved_degrees : "saves"
    degrees  ||--o{ saved_degrees : "saved in"
    users    |o--o{ sessions : "has"
```

Catalog tables use readable string keys such as `uf`, `nursing-bsn` and `rn`. These keys appear in URLs such as `/colleges/uf`, so changing one breaks links and saved lists. `users` and `high_schools` use auto-increment integers.

---

## Catalog tables

### `colleges`

Model: `App\Models\College`. Every public university, state college and private university in the dataset.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar` | 255 | no | none | **Primary key.** Slug, e.g. `uf`, `valencia`. |
| `name` | `string` | `varchar` | 255 | no | none | Full name, e.g. "University of Florida". |
| `short` | `string` | `varchar` | 255 | no | none | Short label used on map pins and in the compare tray, e.g. "UF". |
| `type` | `string` | `varchar` | 255 | no | none | Sector key. One of `University`, `State College`, `Private University`. Colours and labels for each live in `config/florida.php` under `sectors`. |
| `city` | `string` | `varchar` | 255 | no | none | |
| `region` | `string` | `varchar` | 255 | no | none | e.g. "North Central", "Tampa Bay". Drives the map's Region filter. |
| `lat` | `decimal` | `numeric` | 9, 6 | no | none | Latitude. Cast to `float`. |
| `lon` | `decimal` | `numeric` | 9, 6 | no | none | Longitude. Cast to `float`. |
| `students` | `unsignedInteger` | `integer` | 32-bit | no | none | Enrollment headcount. Sizes the map dots and drives the Size filter. |
| `setting` | `string` | `varchar` | 255 | no | none | e.g. "Big college town". |
| `tuition` | `unsignedInteger` | `integer` | 32-bit | no | none | Whole US dollars per year. In-state rate for public schools, sticker price for private ones. |
| `admit` | `string` | `varchar` | 255 | no | none | Display string, e.g. "Admit rate 23% · avg GPA 4.4" or "Open admission". |
| `vibe` | `text` | `text` | 64 KB | no | none | One- or two-sentence description. |
| `housing` | `text` | `text` | 64 KB | no | none | |

Indexes: primary key on `id`. No timestamps.

### `degrees`

Model: `App\Models\Degree`.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar` | 255 | no | none | **Primary key.** Slug, e.g. `nursing-bsn`, `cs`. |
| `name` | `string` | `varchar` | 255 | no | none | e.g. "Nursing". |
| `credential` | `string` | `varchar` | 255 | no | none | e.g. `BSN`, `AS / BS`, `Certificate`. |
| `field` | `string` | `varchar` | 255 | no | none | One of 11 fields such as `Health`, `Computing`, `Trades`. Drives the Degrees page Field filter. |
| `years` | `string` | `varchar` | 255 | no | none | Free text such as "4 years", "2 or 4 years", "8-18 months". The front end parses it for sorting and cost estimates. See `yearsNum()` in `resources/js/composables/useFlorida.js`. |
| `why` | `text` | `text` | 64 KB | no | none | Pitch sentence shown under the degree name. |
| `courses` | `json` | `text` | n/a | no | none | Cast to `array`. A list of course names, e.g. `["Anatomy & Physiology", "Pharmacology"]`. |
| `story` | `json` | `text` | n/a | **yes** | `NULL` | Cast to `array`. A graduate story: `{"name", "from", "school", "quote", "now"}`, all strings. When it is null, the degree page shows a placeholder. |

Indexes: primary key on `id`. No timestamps.

### `careers`

Model: `App\Models\Career`.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar` | 255 | no | none | **Primary key.** Slug, e.g. `rn`. |
| `title` | `string` | `varchar` | 255 | no | none | e.g. "Registered Nurse". |
| `fl_median` | `unsignedInteger` | `integer` | 32-bit | no | none | Florida median pay, whole dollars. |
| `pay_low` | `unsignedInteger` | `integer` | 32-bit | no | none | Low end of the typical pay range. The seeder sets it to the median × 0.74, rounded to the nearest $100. |
| `pay_high` | `unsignedInteger` | `integer` | 32-bit | no | none | High end of the range. Median × 1.38, rounded to the nearest $100. |
| `growth` | `string` | `varchar` | 255 | no | none | Outlook label, e.g. "High demand", "Very high demand". The Careers page sorts on keywords in this text. |
| `description` | `text` | `text` | 64 KB | no | none | Short job description. The front end calls it `desc`. |
| `day` | `text` | `text` | 64 KB | no | none | "What the day is like". Sent only to the career detail page. |

Indexes: primary key on `id`. No timestamps.

### `college_degree`

Links each degree to the campuses that offer it. `Degree::colleges()` and `College::degrees()` read it.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `degree_id` | `string` | `varchar` | 255 | no | none | → `degrees.id`, `ON DELETE CASCADE`. |
| `college_id` | `string` | `varchar` | 255 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `position` | `unsignedSmallInteger` | `integer` | 16-bit | no | none | Display order within a degree, starting at 0. `Degree::colleges()` orders by it. The plan page shows the first four when a student has saved none. |

Indexes: composite primary key on (`degree_id`, `college_id`).

### `career_degree`

Links each degree to the careers it leads to.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `degree_id` | `string` | `varchar` | 255 | no | none | → `degrees.id`, `ON DELETE CASCADE`. |
| `career_id` | `string` | `varchar` | 255 | no | none | → `careers.id`, `ON DELETE CASCADE`. |
| `position` | `unsignedSmallInteger` | `integer` | 16-bit | no | none | Display order within a degree, starting at 0. |

Indexes: composite primary key on (`degree_id`, `career_id`).

### `high_schools`

Model: `App\Models\HighSchool`. A placeholder roster of Florida high schools with coordinates. Every "miles from home" figure is measured from the school a student picks in settings.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `integer` | 64-bit | no | auto-increment | **Primary key.** |
| `name` | `string` | `varchar` | 255 | no | none | e.g. "Riverview High School". |
| `city` | `string` | `varchar` | 255 | no | none | Indexed. The list of distinct cities is also the list of valid `users.home_override` values. |
| `lat` | `decimal` | `numeric` | 9, 6 | no | none | Cast to `float`. |
| `lon` | `decimal` | `numeric` | 9, 6 | no | none | Cast to `float`. |

Indexes: primary key on `id`; `high_schools_city_index` on `city`.

`CatalogSeeder` deletes and reinserts every high school, so their ids change on each reseed. Users point at schools by id, so reseeding without `migrate:fresh` sets every user's `high_school_id` to `NULL` through the foreign key.

---

## Account tables

### `users`

Model: `App\Models\User`. Laravel's standard columns plus the student profile, added by `2026_10_01_000002_add_profile_to_users_table`.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `integer` | 64-bit | no | auto-increment | **Primary key.** |
| `name` | `string` | `varchar` | 255 | no | none | Full name. Initials and first name in the header come from this. |
| `email` | `string` | `varchar` | 255 | no | none | Unique (`users_email_unique`). |
| `email_verified_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | Not used yet; there is no email verification flow. |
| `password` | `string` | `varchar` | 255 | no | none | Bcrypt hash. The model's `hashed` cast hashes on assignment. |
| `remember_token` | `rememberToken` (`string`) | `varchar` | 100 | yes | `NULL` | Set when "Keep me signed in" is ticked. |
| `created_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | Set by Eloquent. |
| `updated_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | Set by Eloquent. |
| `high_school_id` | `foreignId` (`unsignedBigInteger`) | `integer` | 64-bit | yes | `NULL` | → `high_schools.id`, `ON DELETE SET NULL`. Their hometown, unless `home_override` is set. Registration requires it, but the column stays nullable so a school can be deleted, and so accounts created before that rule still load. |
| `home_override` | `string` | `varchar` | 255 | yes | `NULL` | City name for students who live somewhere other than their school's town. Validation only accepts a city that appears in `high_schools.city`; there is no foreign key. When both this and `high_school_id` are empty, `User::home()` falls back to Sarasota. |
| `grad_year` | `string` | `varchar` | 4 | yes | `NULL` | e.g. `"2028"`. Validation accepts the current year minus 4 through plus 8. |
| `plan_degree_id` | `string` | `varchar` | 255 | yes | `NULL` | → `degrees.id`, `ON DELETE SET NULL`. The one degree the "My plan" page is built around. |
| `plan_done` | `json` | `text` | n/a | yes | `NULL` | Cast to `array`. Checklist state keyed by task id: `{"bright": bool, "visit": bool, "courses": bool, "talk": bool, "apply": bool}`. Missing keys mean not done. Valid task ids are in `PlanController::TASKS`. |
| `notify` | `json` | `text` | n/a | yes | `NULL` | Cast to `array`. Email preferences: `{"deadlines": bool, "openhouse": bool, "digest": bool}`. Registration sets `deadlines` and `openhouse` on and `digest` off. Keys are listed in `User::NOTIFICATIONS`. |

Indexes: primary key on `id`; `users_email_unique` on `email`.

### `saved_colleges`

A student's saved campuses. It joins `users` to `colleges`, and `User::savedColleges()` reads it.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `user_id` | `foreignId` (`unsignedBigInteger`) | `integer` | 64-bit | no | none | → `users.id`, `ON DELETE CASCADE`. |
| `college_id` | `string` | `varchar` | 255 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `created_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | When it was saved. Lists are ordered by this. |
| `updated_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | |

Indexes: composite primary key on (`user_id`, `college_id`), so a campus can only be saved once per user.

### `saved_degrees`

A student's saved degrees, accessed through `User::savedDegrees()`. Same shape as `saved_colleges`.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `user_id` | `foreignId` (`unsignedBigInteger`) | `integer` | 64-bit | no | none | → `users.id`, `ON DELETE CASCADE`. |
| `degree_id` | `string` | `varchar` | 255 | no | none | → `degrees.id`, `ON DELETE CASCADE`. |
| `created_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | When it was saved. |
| `updated_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | |

Indexes: composite primary key on (`user_id`, `degree_id`).

A signed-out Save does not write here. It goes into the session as `pending_save` and is written once the student registers or logs in.

### `password_reset_tokens`

Laravel default. The app has no password reset flow yet, so this table stays empty.

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `email` | `string` | `varchar` | 255 | no | none | **Primary key.** |
| `token` | `string` | `varchar` | 255 | no | none | Hashed token. |
| `created_at` | `timestamp` | `datetime` | n/a | yes | `NULL` | |

---

## Framework tables

These belong to Laravel. They are used because `.env` sets `SESSION_DRIVER`, `CACHE_STORE` and `QUEUE_CONNECTION` to `database`.

### `sessions`

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar` | 255 | no | none | **Primary key.** Session id. |
| `user_id` | `foreignId` (`unsignedBigInteger`) | `integer` | 64-bit | yes | `NULL` | Indexed. No foreign-key constraint. |
| `ip_address` | `string` | `varchar` | 45 | yes | `NULL` | 45 fits an IPv6 address. |
| `user_agent` | `text` | `text` | 64 KB | yes | `NULL` | |
| `payload` | `longText` | `text` | 4 GB | no | none | Serialized session data, including `pending_save`. |
| `last_activity` | `integer` | `integer` | 32-bit | no | none | Unix timestamp. Indexed. |

Indexes: primary key on `id`; `sessions_user_id_index`; `sessions_last_activity_index`.

### `cache`

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `key` | `string` | `varchar` | 255 | no | none | **Primary key.** Stored with the cache prefix, so the catalog lives under a key ending in `catalog.v1`. |
| `value` | `mediumText` | `text` | 16 MB | no | none | Serialized value. |
| `expiration` | `integer` | `integer` | 32-bit | no | none | Unix timestamp. Indexed. |

### `cache_locks`

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `key` | `string` | `varchar` | 255 | no | none | **Primary key.** |
| `owner` | `string` | `varchar` | 255 | no | none | |
| `expiration` | `integer` | `integer` | 32-bit | no | none | Indexed. |

### `jobs`

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `integer` | 64-bit | no | auto-increment | **Primary key.** |
| `queue` | `string` | `varchar` | 255 | no | none | Indexed. |
| `payload` | `longText` | `text` | 4 GB | no | none | |
| `attempts` | `unsignedTinyInteger` | `integer` | 8-bit | no | none | |
| `reserved_at` | `unsignedInteger` | `integer` | 32-bit | yes | `NULL` | Unix timestamp. |
| `available_at` | `unsignedInteger` | `integer` | 32-bit | no | none | Unix timestamp. |
| `created_at` | `unsignedInteger` | `integer` | 32-bit | no | none | Unix timestamp, not a `datetime`. |

### `job_batches`

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar` | 255 | no | none | **Primary key.** |
| `name` | `string` | `varchar` | 255 | no | none | |
| `total_jobs` | `integer` | `integer` | 32-bit | no | none | |
| `pending_jobs` | `integer` | `integer` | 32-bit | no | none | |
| `failed_jobs` | `integer` | `integer` | 32-bit | no | none | |
| `failed_job_ids` | `longText` | `text` | 4 GB | no | none | |
| `options` | `mediumText` | `text` | 16 MB | yes | `NULL` | |
| `cancelled_at` | `integer` | `integer` | 32-bit | yes | `NULL` | Unix timestamp. |
| `created_at` | `integer` | `integer` | 32-bit | no | none | Unix timestamp. |
| `finished_at` | `integer` | `integer` | 32-bit | yes | `NULL` | Unix timestamp. |

### `failed_jobs`

| Column | Laravel type | SQLite type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `integer` | 64-bit | no | auto-increment | **Primary key.** |
| `uuid` | `string` | `varchar` | 255 | no | none | Unique (`failed_jobs_uuid_unique`). |
| `connection` | `text` | `text` | 64 KB | no | none | |
| `queue` | `text` | `text` | 64 KB | no | none | |
| `payload` | `longText` | `text` | 4 GB | no | none | |
| `exception` | `longText` | `text` | 4 GB | no | none | |
| `failed_at` | `timestamp` | `datetime` | n/a | no | `CURRENT_TIMESTAMP` | The only column in the schema with a database-level default. |

---

## Checking this against the live database

```bash
php artisan db:show              # tables and sizes
php artisan db:table users       # columns, types and indexes for one table
sqlite3 database/database.sqlite ".schema users"   # the exact DDL SQLite stored
```

The 64 KB, 16 MB and 4 GB sizes listed for `text`, `mediumText` and `longText` are MySQL's limits. SQLite stores all three as `text`, capped at about 1 GB by default.
