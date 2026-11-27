# Database schema

This is the schema as of migration `2026_11_26_000002_create_sent_notifications_table`. It covers every table the app creates. The app and the tests both run on MySQL 8: the app on the `college` database set in `.env`, the tests on `college_testing`, set in `phpunit.xml`. Each test run migrates and seeds `college_testing` once, and every test runs in a transaction that's rolled back. The migrations in `database/migrations/` are the source of truth. When a migration changes, update this file in the same commit. Where each table's data comes from, and what the data files still lack, is in [data-sources.md](data-sources.md).

## How to read the column tables

Each table lists two types for every column. **Laravel type** is what the migration declares. **MySQL type** is the column MySQL created from it, as `php artisan db:table` shows it.

MySQL enforces lengths, `unsigned` and foreign keys. A foreign key with no `ON DELETE` rule blocks deleting the row it points at. Booleans are `tinyint(1)`, 0 or 1, and the models cast them to `true` or `false`. Decimals come back as floats through the model casts.

"Nullable: no" with no default means the app must supply a value on insert.

MySQL caps index names at 64 characters, so a long composite index gets a short name in its migration, like `college_deadlines_unique`.

## Overview

| Table | Purpose |
|---|---|
| [`sectors`](#sectors) | The three kinds of school. |
| [`regions`](#regions) | Map regions such as "West Central". |
| [`counties`](#counties) | Florida's 67 counties. |
| [`fields`](#fields) | Fields of study. |
| [`credentials`](#credentials) | Awards a degree can give. |
| [`outlooks`](#outlooks) | Hiring outlook labels for careers. |
| [`strength_metrics`](#strength_metrics) | Columns of the home page strengths table. |
| [`colleges`](#colleges) | Every college and university in the catalog. |
| [`college_campuses`](#college_campuses) | Branch campuses, such as USF St. Petersburg. Listed on the college page, not the map. |
| [`degrees`](#degrees) | Programs of study. |
| [`careers`](#careers) | Jobs the degrees lead to. |
| [`high_schools`](#high_schools) | Florida public high schools. |
| [`college_programs`](#college_programs) | Each college's version of a degree, and the link between colleges and degrees. |
| [`career_degree`](#career_degree) | Which careers a degree leads to. |
| [`degree_pathways`](#degree_pathways) | Routes from one degree to the next, such as a certificate into an AS. |
| [`degree_stories`](#degree_stories) | "Someone who did it" on the degree page. |
| [`college_strengths`](#college_strengths) | Home page strengths table: one score per college per metric. |
| [`college_media`](#college_media) | Campus photos and video tours. |
| [`college_deadlines`](#college_deadlines) | Application deadlines. |
| [`college_events`](#college_events) | Open houses and visit days. |
| [`users`](#users) | Laravel's users table plus the student profile. |
| [`saved_colleges`](#saved_colleges) | A student's saved colleges. |
| [`saved_degrees`](#saved_degrees) | A student's saved degrees. |
| [`sent_notifications`](#sent_notifications) | Reminder emails already sent, so none goes out twice. |
| [`user_plan_tasks`](#user_plan_tasks) | Ticked plan checklist items, each recorded against the plan degree it was ticked under, so switching plans and back restores that plan's progress. |
| [`password_reset_tokens`](#password_reset_tokens) | Laravel password reset tokens. |
| `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | [Framework tables](#framework-tables). |
| `migrations` | Laravel's migration log. |

## Relationships

```mermaid
erDiagram
    regions ||--o{ counties : "groups"
    counties ||--o{ colleges : "hosts"
    counties ||--o{ college_campuses : "hosts"
    counties ||--o{ high_schools : "hosts"
    sectors ||--o{ colleges : "classifies"
    colleges ||--o{ college_campuses : "has branch"
    colleges ||--o{ college_programs : "offers"
    degrees ||--o{ college_programs : "offered as"
    degrees ||--o{ career_degree : "leads to"
    careers ||--o{ career_degree : "reached by"
    outlooks ||--o{ careers : "rates"
    fields ||--o{ degrees : "groups"
    credentials ||--o{ degrees : "awarded by"
    degrees ||--o{ degree_pathways : "leads on to"
    degrees ||--o{ degree_stories : "told by"
    colleges |o--o{ degree_stories : "studied at"
    colleges ||--o{ college_strengths : "scored on"
    strength_metrics ||--o{ college_strengths : "measures"
    colleges ||--o{ college_media : "shown in"
    college_campuses |o--o{ college_media : "shown in"
    colleges ||--o{ college_deadlines : "sets"
    colleges ||--o{ college_events : "hosts"
    high_schools |o--o{ users : "attended by"
    degrees |o--o{ users : "is plan of"
    users ||--o{ saved_colleges : "saves"
    colleges ||--o{ saved_colleges : "saved in"
    users ||--o{ saved_degrees : "saves"
    degrees ||--o{ saved_degrees : "saved in"
    users ||--o{ user_plan_tasks : "ticks"
```

Catalog tables use readable string keys such as `uf`, `nursing-bsn` and `rn`, because those keys appear in URLs. `counties` uses the FLDOE district number. Everything else uses auto-increment integers.

---

## Lookup tables

Small reference tables. They change only when the catalog is reseeded.

### `sectors`

Model: `App\Models\Sector`. The three kinds of school. Ids match the `sector` values in `docs/source-data/colleges.json`. Badge and map colours stay in `config/florida.php`, keyed by these ids.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(40)` | 40 | no | none | **Primary key.** Slug: `state_university`, `state_college` or `private_college_university`. |
| `label` | `string` | `varchar(40)` | 40 | no | none | Full badge text, e.g. "Public university". |
| `short_label` | `string` | `varchar(20)` | 20 | no | none | Small badge text in lists, e.g. "Private". |
| `control` | `string` | `varchar(10)` | 10 | no | none | `public` or `private`. Picks the tuition wording on the college page. |
| `position` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | Legend and filter order. |

Indexes: primary key on `id`.

### `regions`

Model: `App\Models\Region`. Map regions such as "West Central". Each is a group of whole counties.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(40)` | 40 | no | none | **Primary key.** Slug, e.g. `north-central`. |
| `name` | `string` | `varchar(40)` | 40 | no | none | Display name. Drives the map's Region filter. |

Indexes: primary key on `id`; unique `regions_name_unique` on (`name`).

### `counties`

Model: `App\Models\County`. Florida's 67 counties. Campuses and high schools point here and get their region from it.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | **Primary key.** FLDOE district number, 1 to 67 in alphabetical order. Each county is its own school district, so the high school file joins on it. |
| `name` | `string` | `varchar(40)` | 40 | no | none | e.g. "Sarasota". |
| `fips_code` | `char` | `char(5)` | 5 | no | none | Census code, e.g. `12115`. |
| `region_id` | `string` | `varchar(40)` | 40 | no | none | → `regions.id`. Region the county belongs to. |

Indexes: primary key on `id`; unique `counties_fips_code_unique` on (`fips_code`); unique `counties_name_unique` on (`name`).

### `fields`

Model: `App\Models\Field`. Fields of study. The Degrees page filter and the saved degrees grouping read these.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(40)` | 40 | no | none | **Primary key.** Slug, e.g. `public-service`. |
| `name` | `string` | `varchar(40)` | 40 | no | none | e.g. "Public Service". |
| `position` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | Sort order. |

Indexes: primary key on `id`; unique `fields_name_unique` on (`name`).

### `credentials`

Model: `App\Models\Credential`. Awards a degree can give. Each degree gives exactly one.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `code` | `string` | `varchar(12)` | 12 | no | none | **Primary key.** Short code shown on screen, e.g. `BSN`, `AA`, `Certificate`. |
| `name` | `string` | `varchar(80)` | 80 | no | none | e.g. "Bachelor of Science in Nursing". |
| `level` | `string` | `varchar(20)` | 20 | no | none | `certificate`, `associate` or `bachelor`. |
| `typical_months` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | **yes** | `NULL` | Usual full-time length. |

Indexes: primary key on `code`.

### `outlooks`

Model: `App\Models\Outlook`. Hiring outlook labels for careers.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(40)` | 40 | no | none | **Primary key.** Slug, e.g. `high-demand`. |
| `label` | `string` | `varchar(40)` | 40 | no | none | e.g. "High demand". |
| `rank` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | Sort order on the Careers page. 0 is strongest. |

Indexes: primary key on `id`.

### `strength_metrics`

Model: `App\Models\StrengthMetric`. Columns of the home page strengths table.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(20)` | 20 | no | none | **Primary key.** Slug, e.g. `research`. |
| `label` | `string` | `varchar(40)` | 40 | no | none | Column header, e.g. "Research & labs". |
| `note` | `string` | `varchar(255)` | 255 | no | none | Header tooltip. |
| `position` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | Column order. |

Indexes: primary key on `id`.

---

## Catalog tables

What students browse. Catalog ids are slugs that appear in URLs, so changing one breaks links and saved lists.

### `colleges`

Model: `App\Models\College`. Every college and university in the catalog. The main campus address lives here; branch campuses are in `college_campuses`.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(40)` | 40 | no | none | **Primary key.** Slug used in `/colleges/{id}`, e.g. `uf`. |
| `name` | `string` | `varchar(120)` | 120 | no | none | e.g. "University of Florida". |
| `short_name` | `string` | `varchar(20)` | 20 | no | none | e.g. "UF". Compare tray chips and the plan's visit task. |
| `sector_id` | `string` | `varchar(40)` | 40 | no | none | → `sectors.id`. |
| `city` | `string` | `varchar(80)` | 80 | no | none | Town name, display only. |
| `county_id` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | → `counties.id`. Region comes from the county. |
| `street` | `string` | `varchar(120)` | 120 | yes | none | Main campus street address. |
| `zip` | `string` | `varchar(10)` | 10 | yes | none |  |
| `phone` | `string` | `varchar(20)` | 20 | **yes** | `NULL` | Main admissions or switchboard number. |
| `website_url` | `string` | `varchar(255)` | 255 | yes | none | Linked from the college page. |
| `lat` | `decimal` | `decimal(9,6)` | 9, 6 | no | none | Main campus. Places the map dot. Cast to `float`. |
| `lon` | `decimal` | `decimal(9,6)` | 9, 6 | no | none | Cast to `float`. |
| `enrollment` | `unsignedInteger` | `int unsigned` | 32-bit | **yes** | `NULL` | Total headcount. Null when unknown. Sizes the map dot and drives the Size filter. |
| `undergrad_enrollment` | `unsignedInteger` | `int unsigned` | 32-bit | **yes** | `NULL` | Undergraduate headcount. |
| `setting` | `string` | `varchar(40)` | 40 | yes | none | IPEDS locale: Large city, Midsize city, Small city, Suburban, Small town or Rural. |
| `tuition_in_state` | `unsignedInteger` | `int unsigned` | 32-bit | yes | none | Tuition plus required fees for a full-time undergrad, whole dollars a year, at the Florida-resident rate. Private schools charge everyone the sticker price. |
| `tuition_out_of_state` | `unsignedInteger` | `int unsigned` | 32-bit | yes | none | Same, at the non-resident rate. Equal to `tuition_in_state` for private schools. |
| `tuition_year` | `string` | `varchar(7)` | 7 | yes | none | Academic year both figures are for, e.g. `2025-26`. Shown next to the price. |
| `net_price_calculator_url` | `string` | `varchar(255)` | 255 | yes | none | The school's net price calculator, which every school taking federal aid must publish. The degree page links to it. |
| `admit_rate` | `decimal` | `decimal(4,1)` | 4, 1 | **yes** | `NULL` | Percent admitted. `NULL` for open admission. |
| `avg_gpa` | `decimal` | `decimal(3,2)` | 3, 2 | **yes** | `NULL` | Average weighted GPA of admitted students. |
| `open_admission` | `boolean` | `tinyint(1)` | n/a | no | `false` | The UI shows "Open admission" in place of rate and GPA. |
| `rolling_admission` | `boolean` | `tinyint(1)` | n/a | no | `false` | Reviews applications as they arrive. The UI shows "Rolling admission" where it would list deadlines. |
| `test_policy` | `string` | `varchar(20)` | 20 | **yes** | `NULL` | Whether applying takes an SAT, ACT or CLT score: `required`, `optional` or `not_required`. Open admission is always `not_required`. `NULL` shows Unknown. |
| `vibe` | `text` | `text` | 64 KB | no | none | One or two sentences on the place. |
| `housing` | `text` | `text` | 64 KB | yes | none | Housing summary. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: primary key on `id`.

### `college_campuses`

Model: `App\Models\CollegeCampus`. Branch campuses, such as USF St. Petersburg.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `college_id` | `string` | `varchar(40)` | 40 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `name` | `string` | `varchar(120)` | 120 | no | none | Branch name without the college, e.g. "St. Petersburg". |
| `street` | `string` | `varchar(120)` | 120 | no | none |  |
| `city` | `string` | `varchar(80)` | 80 | no | none | Town name, display only. |
| `county_id` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | → `counties.id`. Region comes from the county. |
| `zip` | `string` | `varchar(10)` | 10 | no | none |  |
| `phone` | `string` | `varchar(20)` | 20 | **yes** | `NULL` |  |
| `lat` | `decimal` | `decimal(9,6)` | 9, 6 | yes | none | Null when no geocoder knows the address. Branches aren't on the map. Cast to `float`. |
| `lon` | `decimal` | `decimal(9,6)` | 9, 6 | yes | none | Cast to `float`. |
| `position` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | Display order. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: primary key on `id`.

### `degrees`

Model: `App\Models\Degree`. Programs of study. Each gives exactly one credential; routes from one degree into another, such as a certificate into an AS, are in `degree_pathways`.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(40)` | 40 | no | none | **Primary key.** Slug used in `/degrees/{id}`, e.g. `nursing-bsn`. |
| `name` | `string` | `varchar(120)` | 120 | no | none | e.g. "Nursing". |
| `credential_code` | `string` | `varchar(12)` | 12 | no | none | → `credentials.code`. |
| `field_id` | `string` | `varchar(40)` | 40 | no | none | → `fields.id`. |
| `duration_label` | `string` | `varchar(40)` | 40 | yes | none | Time to finish as shown, e.g. "8-18 months". |
| `duration_min_months` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | yes | none | Shortest full-time route. Used for sorting and cost estimates. |
| `duration_max_months` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | yes | none | Longest full-time route. |
| `why` | `text` | `text` | 64 KB | no | none | Why someone would pick it. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: primary key on `id`.

### `careers`

Model: `App\Models\Career`. Jobs the degrees lead to. Pay is whole dollars a year in Florida, from the BLS Occupational Employment and Wage Statistics survey. The typical range is the middle half of Florida workers in the job.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(40)` | 40 | no | none | **Primary key.** Slug used in `/careers/{id}`, e.g. `rn`. |
| `title` | `string` | `varchar(120)` | 120 | no | none | e.g. "Registered Nurse". |
| `soc_code` | `char` | `char(7)` | 7 | no | none | BLS occupation code, e.g. `29-1141`. Joins the career to Florida wage data. |
| `pay_low` | `unsignedInteger` | `int unsigned` | 32-bit | **yes** | `NULL` | 25th percentile. The four pay columns are null together where BLS publishes no Florida annual wage. Low end of "typical pay". |
| `pay_median` | `unsignedInteger` | `int unsigned` | 32-bit | **yes** | `NULL` | 50th percentile. Sorts the home page's featured jobs. |
| `pay_high` | `unsignedInteger` | `int unsigned` | 32-bit | **yes** | `NULL` | 75th percentile. High end of "typical pay". |
| `pay_year` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | **yes** | `NULL` | Survey year the three pay figures come from, e.g. 2025. |
| `pay_area` | `char` | `char(2)` | 2 | **yes** | `NULL` | `FL` for Florida statewide pay, `US` for the national figure where BLS publishes no Florida wage. Null when there's no pay. |
| `pay_hourly` | `boolean` | `tinyint(1)` | n/a | no | `false` | BLS pays this job by the hour only, so the three figures are hourly percentiles times 2,080 and the app shows them as estimates. |
| `outlook_id` | `string` | `varchar(40)` | 40 | yes | none | → `outlooks.id`. |
| `outlook_note` | `string` | `varchar(60)` | 60 | **yes** | `NULL` | Qualifier after the label, e.g. "on Space Coast". |
| `description` | `text` | `text` | 64 KB | no | none | What the job is. |
| `day_description` | `text` | `text` | 64 KB | no | none | What a working day is like. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: primary key on `id`; unique `careers_soc_code_unique` on (`soc_code`).

### `high_schools`

Model: `App\Models\HighSchool`. Florida public high schools. A student's school is their home, the starting point for every "miles from home" figure. Seeders match schools on (`district_number`, `school_number`) and update them in place. A school that drops out of a later FLDOE file stays in the table, so students who picked it keep their school.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** Stable across reseeds, because seeders upsert on the FLDOE pair below. |
| `district_number` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | FLDOE district, e.g. 58 for Sarasota. 1 to 67 are counties; 81, 85 and 86 are college-run schools, so this is not a foreign key. |
| `school_number` | `char` | `char(4)` | 4 | no | none | FLDOE school number within the district, e.g. `0021`. Leading zeros kept. |
| `name` | `string` | `varchar(120)` | 120 | no | none | e.g. "Riverview High School". |
| `city` | `string` | `varchar(80)` | 80 | no | none | Town name, display only. |
| `county_id` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | → `counties.id`. Region comes from the county. |
| `lat` | `decimal` | `decimal(9,6)` | 9, 6 | no | none | Cast to `float`. |
| `lon` | `decimal` | `decimal(9,6)` | 9, 6 | no | none | Cast to `float`. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: primary key on `id`; unique `high_schools_district_number_school_number_unique` on (`district_number`, `school_number`).

---

## Link and detail tables

Links between catalog rows and the detail rows hanging off them. Deleting a college or degree deletes these too.

### `college_programs`

Each college's own version of a degree, and the link between colleges and degrees. One college can have several programs for one degree, such as separate nursing tracks.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` | `bigint unsigned` | 64-bit | no | auto-increment | Primary key. |
| `college_id` | `string` | `varchar(40)` | 40 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `degree_id` | `string` | `varchar(40)` | 40 | no | none | → `degrees.id`, `ON DELETE CASCADE`. |
| `name` | `string` | `varchar(160)` | 160 | no | none | As the school names it, including any track. |
| `credential` | `string` | `varchar(80)` | 80 | no | none | As the school prints it, e.g. B.S.E.E. |
| `department` | `string` | `varchar(120)` | 120 | yes | `NULL` | School or college within the university. |
| `credits` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | yes | `NULL` | Credit hours to graduate. |
| `url` | `string` | `varchar(255)` | 255 | yes | none | The program page. |
| `description` | `text` | `text` | none | yes | `NULL` | A 1 or 2 sentence summary written from the school's program page. Null shows Unknown. |
| `online` | `boolean` | `tinyint(1)` | none | yes | `NULL` | Fully online. Null when unknown. |
| `created_at`, `updated_at` | `timestamps` | `datetime` | none | yes | `NULL` | |

Indexes: primary key on `id`; `college_programs_degree_id_college_id_index` on (`degree_id`, `college_id`); `college_programs_college_id_index` on (`college_id`).

### `career_degree`

Which careers a degree leads to. The app lists them by title.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `degree_id` | `string` | `varchar(40)` | 40 | no | none | → `degrees.id`, `ON DELETE CASCADE`. |
| `career_id` | `string` | `varchar(40)` | 40 | no | none | → `careers.id`, `ON DELETE CASCADE`. |

Indexes: composite primary key on (`degree_id`, `career_id`).

### `degree_pathways`

Routes from one degree to the next. Today every row is a certificate into the AS the state inventory lists as its parent; AS and AA into bachelor's routes aren't collected yet. Read through `Degree::nextDegrees()` and `Degree::previousDegrees()`.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `from_degree_id` | `string` | `varchar(40)` | 40 | no | none | → `degrees.id`, `ON DELETE CASCADE`. The first degree. |
| `to_degree_id` | `string` | `varchar(40)` | 40 | no | none | → `degrees.id`, `ON DELETE CASCADE`. The degree it leads to. Must differ from `from_degree_id`, checked in the app. |
| `note` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | One line on how the step works. |

Indexes: composite primary key on (`from_degree_id`, `to_degree_id`).

### `degree_stories`

Model: `App\Models\DegreeStory`. "Someone who did it" on the degree page. The page shows the lowest `position`.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `degree_id` | `string` | `varchar(40)` | 40 | no | none | → `degrees.id`, `ON DELETE CASCADE`. |
| `person_name` | `string` | `varchar(80)` | 80 | no | none | First name and initial. |
| `hometown` | `string` | `varchar(80)` | 80 | no | none | As quoted. |
| `college_id` | `string` | `varchar(40)` | 40 | **yes** | `NULL` | → `colleges.id`, `ON DELETE SET NULL`. Where they studied. With `grad_year` it makes the "UCF '23" line. |
| `grad_year` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | **yes** | `NULL` |  |
| `quote` | `text` | `text` | 64 KB | no | none |  |
| `current_role` | `string` | `varchar(160)` | 160 | no | none | e.g. "ICU nurse at AdventHealth Orlando". |
| `position` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none |  |

Indexes: primary key on `id`.

### `college_strengths`

Home page strengths table: one score per college per metric. Read through `College::strengths()`, with the score on the pivot.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `college_id` | `string` | `varchar(40)` | 40 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `metric_id` | `string` | `varchar(20)` | 20 | no | none | → `strength_metrics.id`, `ON DELETE CASCADE`. |
| `score` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | 1 fair, 2 solid, 3 strong, 4 standout. |

Indexes: composite primary key on (`college_id`, `metric_id`).

### `college_media`

Model: `App\Models\CollegeMedia`. Campus photos and video tours. Files live on the default disk, `FILESYSTEM_DISK` in `.env`: `public` locally, the Laravel Cloud bucket's disk name when hosted. A video tour can instead be a YouTube link. Every row has either `disk` and `path` or `external_url`, never both, and only `video` rows use `external_url`. The source file keeps this rule; nothing else enforces it. `CollegeMedia::url()` returns the YouTube link; on a local disk, the site-relative `/storage/...` path when the file exists; on a bucket, its public URL joined to `path`. A bucket with no public URL (a private Cloud bucket) gets null, since its storage endpoint only answers signed requests. It returns null otherwise, so the page falls back to the placeholder. Deleting a row through the Eloquent model deletes its file. The admin and the seeders delete rows directly, which leaves the file in place. Locally `FILESYSTEM_DISK=public`: copy `docs/source-data/media` into `storage/app/public/media` and run `php artisan storage:link` once. On Laravel Cloud the attached bucket is the default disk; `php artisan app:upload-media` puts the files under `media/` (see docs/deploy.md). Reseed after changing the disk, since each row stores it. A row can show a branch campus. The cover photo is the college's `campus` row with the lowest `position`. Every photo carries its licence and source, and the page prints `credit` and `license` under it, linked to `license_url`. A college with no photos shows a placeholder.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `college_id` | `string` | `varchar(40)` | 40 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `college_campus_id` | `unsignedBigInteger` | `bigint unsigned` | 64-bit | **yes** | `NULL` | → `college_campuses.id`, `ON DELETE CASCADE`. Null for the main campus. |
| `kind` | `string` | `varchar(20)` | 20 | no | none | `campus`, `dorm`, `town` or `video`. |
| `disk` | `string` | `varchar(20)` | 20 | **yes** | `NULL` | Laravel filesystem disk from `FILESYSTEM_DISK` at seed time: `public` locally, the Laravel Cloud bucket's disk name when hosted. |
| `path` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | Object key, e.g. `media/uf/campus-0.jpg`. |
| `external_url` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | YouTube link for a video tour. |
| `mime_type` | `string` | `varchar(60)` | 60 | **yes** | `NULL` |  |
| `size_bytes` | `unsignedBigInteger` | `bigint unsigned` | 64-bit | **yes** | `NULL` | 64-bit because a video can pass 4 GB. |
| `width` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | **yes** | `NULL` | Pixels. Lets the page reserve space while the image loads. |
| `height` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | **yes** | `NULL` |  |
| `alt_text` | `string` | `varchar(255)` | 255 | **yes** | `NULL` |  |
| `caption` | `string` | `varchar(120)` | 120 | **yes** | `NULL` | What the photo shows, e.g. Century Tower. |
| `credit` | `string` | `varchar(120)` | 120 | **yes** | `NULL` | Photographer or owner, as the licence asks. Required for CC BY and CC BY-SA, optional for CC0 and public domain, null for video. |
| `license` | `string` | `varchar(40)` | 40 | **yes** | `NULL` | `CC0`, `Public domain`, `CC BY 4.0`, `CC BY-SA 3.0` and so on, or `Permission`. Null for video. |
| `license_url` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | The licence text. Public domain links to the Public Domain Mark. Null for `Permission` and video. |
| `source_url` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | Where the file came from, such as its Wikimedia Commons page. |
| `permission_note` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | For `Permission` rows, who said yes and when, e.g. Email from Rollins marketing, 2026-12-03. Keep the email itself. |
| `position` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | Order within a kind. The lowest `campus` row is the cover photo. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: primary key on `id`; unique `college_media_disk_path_unique` on (`disk`, `path`); `college_media_college_id_kind_position_index` on (`college_id`, `kind`, `position`).

### `college_deadlines`

Model: `App\Models\CollegeDeadline`. Application deadlines. A student's graduating class picks the entry year that applies to them.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `college_id` | `string` | `varchar(40)` | 40 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `entry_term` | `string` | `varchar(10)` | 10 | no | none | `fall`, `spring` or `summer`. |
| `entry_year` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | no | none | Year the student would start. |
| `kind` | `string` | `varchar(30)` | 30 | no | none | `early_decision`, `early_action`, `priority`, `regular` or `final`, the last date to apply. |
| `label` | `string` | `varchar(60)` | 60 | **yes** | `NULL` | The college's own name for the date, or which round it is, e.g. Early Decision II. |
| `due_on` | `date` | `date` | n/a | no | none |  |
| `source_url` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | Admissions page the date came from. |

Indexes: primary key on `id`; unique `college_deadlines_unique` on (`college_id`, `entry_term`, `entry_year`, `kind`, `due_on`).

### `college_events`

Model: `App\Models\CollegeEvent`. Open houses and visit days.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `college_id` | `string` | `varchar(40)` | 40 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `kind` | `string` | `varchar(20)` | 20 | no | none | `open_house` or `visit_day`. |
| `title` | `string` | `varchar(120)` | 120 | no | none |  |
| `starts_at` | `dateTime` | `datetime` | n/a | no | none | Florida local time. |
| `ends_at` | `dateTime` | `datetime` | n/a | **yes** | `NULL` |  |
| `url` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | Sign-up page. |

Indexes: primary key on `id`; `college_events_college_id_starts_at_index` on (`college_id`, `starts_at`).

### `test_dates`

No model. The national SAT, ACT and CLT calendar. The plan page lists the dates a student can still register for and marks which get scores out before their earliest deadline. A date the test maker hasn't published yet stays `NULL`, and the page says so.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `test` | `string` | `varchar(10)` | 10 | no | none | `sat`, `act` or `clt`. |
| `test_on` | `date` | `date` | n/a | no | none | Test day. |
| `register_by` | `date` | `date` | n/a | **yes** | `NULL` | Regular registration deadline. |
| `late_register_by` | `date` | `date` | n/a | **yes** | `NULL` | Last day to register with the late fee. The CLT has none. |
| `scores_by` | `date` | `date` | n/a | **yes** | `NULL` | Day scores are released to students. |
| `note` | `string` | `varchar(160)` | 160 | **yes** | `NULL` | Shown under the date, e.g. that it's projected or taken at home. |
| `source_url` | `string` | `varchar(255)` | 255 | **yes** | `NULL` | The test maker's dates page. Linked from the date. |
| `created_at`, `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: composite primary key on (`test`, `test_on`); `test_dates_test_on_index` on `test_on`.

---

## Account tables

### `users`

Model: `App\Models\User`. Laravel's users table plus the student profile. `User::toAccount()` builds the shape the front end reads.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `first_name` | `string` | `varchar(100)` | 100 | no | none |  |
| `last_name` | `string` | `varchar(100)` | 100 | no | none | `User::name` joins the two for anything that wants one string. |
| `email` | `string` | `varchar(255)` | 255 | no | none | Login. |
| `email_verified_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` | Unused until email verification is turned on. |
| `password` | `string` | `varchar(255)` | 255 | no | none | Hashed through the `hashed` cast. |
| `is_admin` | `boolean` | `tinyint(1)` | n/a | no | `false` | Can open `/admin` and change any data. Not mass assignable, so sign-up can't set it. Set with `php artisan app:admin <email>` or from the admin's Users page. |
| `terms_accepted_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` | When they ticked "I'm 13 or older and agree to the Terms and Privacy Policy" at sign-up. Null for accounts made before the box. |
| `remember_token` | `string` | `varchar(100)` | 100 | **yes** | `NULL` |  |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `high_school_id` | `foreignId` | `bigint unsigned` | 64-bit | **yes** | `NULL` | → `high_schools.id`, `ON DELETE SET NULL`. Required at registration. Nullable so deleting a school keeps the student. |
| `grad_year` | `unsignedSmallInteger` | `smallint unsigned` | 16-bit | **yes** | `NULL` | Graduating class, e.g. 2028. |
| `plan_degree_id` | `string` | `varchar(40)` | 40 | **yes** | `NULL` | → `degrees.id`, `ON DELETE SET NULL`. The one degree the plan page is built around. |
| `notify_deadlines` | `boolean` | `tinyint(1)` | n/a | no | `true` | Application deadline emails. |
| `notify_open_houses` | `boolean` | `tinyint(1)` | n/a | no | `true` | Open house emails. |
| `notify_digest` | `boolean` | `tinyint(1)` | n/a | no | `false` | Monthly email. |

Indexes: primary key on `id`; unique `users_email_unique` on (`email`).

### `saved_colleges`

A student's saved colleges. `created_at` gives the order.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `user_id` | `foreignId` | `bigint unsigned` | 64-bit | no | none | → `users.id`, `ON DELETE CASCADE`. |
| `college_id` | `string` | `varchar(40)` | 40 | no | none | → `colleges.id`, `ON DELETE CASCADE`. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: composite primary key on (`user_id`, `college_id`).

### `saved_degrees`

A student's saved degrees.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `user_id` | `foreignId` | `bigint unsigned` | 64-bit | no | none | → `users.id`, `ON DELETE CASCADE`. |
| `degree_id` | `string` | `varchar(40)` | 40 | no | none | → `degrees.id`, `ON DELETE CASCADE`. |
| `created_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |
| `updated_at` | `timestamp` | `timestamp` | n/a | **yes** | `NULL` |  |

Indexes: composite primary key on (`user_id`, `degree_id`).

### `user_plan_tasks`

Model: `App\Models\UserPlanTask`. Ticked plan checklist items, each recorded against the plan degree it was ticked under, so switching plans and back restores that plan's progress. `test` and `apply` are about the student, so `User::planTasksDone()` counts them as done if ticked under any degree. The task text lives in `Plan.vue`. Eloquent can't address a three-column key, so write these through `$user->planTasks()`.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `user_id` | `foreignId` | `bigint unsigned` | 64-bit | no | none | → `users.id`, `ON DELETE CASCADE`. |
| `degree_id` | `string` | `varchar(40)` | 40 | no | none | → `degrees.id`, `ON DELETE CASCADE`. The plan degree when the task was ticked. |
| `task` | `string` | `varchar(20)` | 20 | no | none | `test`, `visit`, `courses`, `talk` or `apply`. `test` replaced `bright` (check Bright Futures) on 2026-11-27, and old `bright` ticks were deleted. |
| `completed_at` | `timestamp` | `timestamp` | n/a | no | none | When it was ticked. |

Indexes: composite primary key on (`user_id`, `degree_id`, `task`).

### `sent_notifications`

One row per reminder already emailed, so `php artisan app:send-reminders` never sends one twice, even when it reruns or catches up after a missed day.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `user_id` | `foreignId` | `bigint unsigned` | 64-bit | no | none | → `users.id`, `ON DELETE CASCADE`. |
| `about` | `string` | `varchar(60)` | 60 | no | none | What it was for: `deadline:<deadline id>:<14 or 3>` for a deadline reminder, `event:<event id>` for an open house notice. |
| `sent_at` | `timestamp` | `timestamp` | n/a | no | none |  |

Indexes: primary key on `id`; unique on (`user_id`, `about`).

### `password_reset_tokens`

Laravel default. Holds one hashed token per email while a "Forgot password?" link is live. Links expire after 60 minutes.

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `email` | `string` | `varchar(255)` | 255 | no | none | **Primary key.** |
| `token` | `string` | `varchar(255)` | 255 | no | none | Hashed token. |
| `created_at` | `timestamp` | `timestamp` | n/a | yes | `NULL` | |

---

## Framework tables

These belong to Laravel. They are used because `.env` sets `SESSION_DRIVER`, `CACHE_STORE` and `QUEUE_CONNECTION` to `database`.

### `sessions`

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(255)` | 255 | no | none | **Primary key.** Session id. |
| `user_id` | `foreignId` (`unsignedBigInteger`) | `bigint unsigned` | 64-bit | yes | `NULL` | Indexed. No foreign-key constraint. |
| `ip_address` | `string` | `varchar(45)` | 45 | yes | `NULL` | 45 fits an IPv6 address. |
| `user_agent` | `text` | `text` | 64 KB | yes | `NULL` | |
| `payload` | `longText` | `longtext` | 4 GB | no | none | Serialized session data, including `pending_save`. |
| `last_activity` | `integer` | `int` | 32-bit | no | none | Unix timestamp. Indexed. |

Indexes: primary key on `id`; `sessions_user_id_index`; `sessions_last_activity_index`.

### `cache`

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `key` | `string` | `varchar(255)` | 255 | no | none | **Primary key.** Stored with the cache prefix, so the catalog lives under a key ending in `catalog.v2`. |
| `value` | `mediumText` | `mediumtext` | 16 MB | no | none | Serialized value. |
| `expiration` | `integer` | `int` | 32-bit | no | none | Unix timestamp. Indexed. |

### `cache_locks`

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `key` | `string` | `varchar(255)` | 255 | no | none | **Primary key.** |
| `owner` | `string` | `varchar(255)` | 255 | no | none | |
| `expiration` | `integer` | `int` | 32-bit | no | none | Indexed. |

### `jobs`

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `queue` | `string` | `varchar(255)` | 255 | no | none | Indexed. |
| `payload` | `longText` | `longtext` | 4 GB | no | none | |
| `attempts` | `unsignedTinyInteger` | `tinyint unsigned` | 8-bit | no | none | |
| `reserved_at` | `unsignedInteger` | `int unsigned` | 32-bit | yes | `NULL` | Unix timestamp. |
| `available_at` | `unsignedInteger` | `int unsigned` | 32-bit | no | none | Unix timestamp. |
| `created_at` | `unsignedInteger` | `int unsigned` | 32-bit | no | none | Unix timestamp, not a `datetime`. |

### `job_batches`

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `string` | `varchar(255)` | 255 | no | none | **Primary key.** |
| `name` | `string` | `varchar(255)` | 255 | no | none | |
| `total_jobs` | `integer` | `int` | 32-bit | no | none | |
| `pending_jobs` | `integer` | `int` | 32-bit | no | none | |
| `failed_jobs` | `integer` | `int` | 32-bit | no | none | |
| `failed_job_ids` | `longText` | `longtext` | 4 GB | no | none | |
| `options` | `mediumText` | `mediumtext` | 16 MB | yes | `NULL` | |
| `cancelled_at` | `integer` | `int` | 32-bit | yes | `NULL` | Unix timestamp. |
| `created_at` | `integer` | `int` | 32-bit | no | none | Unix timestamp. |
| `finished_at` | `integer` | `int` | 32-bit | yes | `NULL` | Unix timestamp. |

### `failed_jobs`

| Column | Laravel type | MySQL type | Length / precision | Nullable | Default | Notes |
|---|---|---|---|---|---|---|
| `id` | `id` (`bigIncrements`) | `bigint unsigned` | 64-bit | no | auto-increment | **Primary key.** |
| `uuid` | `string` | `varchar(255)` | 255 | no | none | Unique (`failed_jobs_uuid_unique`). |
| `connection` | `text` | `text` | 64 KB | no | none | |
| `queue` | `text` | `text` | 64 KB | no | none | |
| `payload` | `longText` | `longtext` | 4 GB | no | none | |
| `exception` | `longText` | `longtext` | 4 GB | no | none | |
| `failed_at` | `timestamp` | `timestamp` | n/a | no | `CURRENT_TIMESTAMP` | The only column in the schema with a database-level default. |

---

## Checking this against the live database

```bash
php artisan db:show              # tables and sizes
php artisan db:table users       # columns, types and indexes for one table
mysql -uroot college -e "SHOW CREATE TABLE users\G"   # the exact DDL MySQL stored
```

`text`, `mediumText` and `longText` hold up to 64 KB, 16 MB and 4 GB.
