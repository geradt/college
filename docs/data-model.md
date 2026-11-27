# Florida Career Paths: Data Model

Last updated 2026-11-25. Started as a Claude Docs draft; this file is now the copy to edit.

## Overview

The app has 24 tables, not counting Laravel's own (sessions, cache, jobs, password resets). They came from splitting the prototype's packed text fields into real columns, moving lookups out of config files, and holding data the UI promises, like application deadlines and campus photos. All of them exist in the migrations, and the seeders fill them from `docs/source-data` (see [data-sources.md](data-sources.md)).

I built this by reading every page, component and helper in `resources/js` and writing down each value a student can see. Each value then got a home: a column, a lookup table, or a note that the app computes it on the fly.

How to read the rest:

- **Data point inventory.** Every value on screen, grouped by entity, with the pages that show it and where it would live.
- **Table definitions.** One table per database table, with type, length, nullability, keys, a description and a sample value.
- **Gaps and decisions.** Where this design differs from the current schema, and the questions I couldn't settle from the UI alone.
- **Relationships.** A diagram of how the tables connect, at the end.

Types are written as Laravel migration types with the SQL they produce, and the app and its tests run on MySQL. Tables marked **new** or **changed** were new or changed against the prototype's schema; the migrations now hold all of them.

## Data point inventory

The UI shows 67 distinct values. 55 are stored and 12 are computed from stored values. Rows marked *computed* need no column.

### Colleges

| Data point | Example on screen | Where it shows | Stored in |
| --- | --- | --- | --- |
| Name | University of Florida | Map list and card, college page, degree campus cards, strengths table, compare, saved, plan, search | `colleges.name` |
| Short name | UF | Compare tray chips, plan "Visit UF" task | `colleges.short_name` |
| Sector label | Public university | Sector badge on every campus row, map legend, map type filter | `sectors.label` |
| Sector short label | Private | Small badges in lists | `sectors.short_label` |
| Sector colour | Teal dot | Map dots, badges, legend | `config/florida.php` (presentation) |
| Public or private | Private | Picks "In-state tuition" or "Tuition (sticker)" and the cost and admission paragraphs | `sectors.control` |
| City | Gainesville | Almost every campus row | `colleges.city` |
| Region | North Central | College page header, map region filter, compare "Where" | `regions.name` via `colleges.county_id` |
| Location | 29.6436, -82.3549 | Map dot, miles from home | `colleges.lat`, `colleges.lon` |
| Enrollment | 60,187 students | Map dot size, size filter, college facts, compare, saved, search | `colleges.enrollment` |
| Setting | Midsize city | College facts, map card, compare | `colleges.setting` |
| Annual tuition | $6,381 / year (2024-25) | College facts, saved, compare, degree and plan cost lines | `colleges.tuition_in_state` |
| Out-of-state tuition | Not shown yet | Sent to the pages for a later compare row | `colleges.tuition_out_of_state` |
| Tuition year | (2024-25) | Next to the tuition figure on the college page | `colleges.tuition_year` |
| Net price calculator | Estimate your cost with the net price calculator | College page "Paying for it" link | `colleges.net_price_calculator_url` |
| Address, phone, website | 300 SW 13th St, Gainesville · Website | College page header | `colleges.street`, `zip`, `phone`, `website_url` |
| Admit rate | Admit rate 24.2% | College facts, degree campus cards, plan rows, compare, saved | `colleges.admit_rate` |
| Average GPA | avg GPA 3.92 | Same places as admit rate | `colleges.avg_gpa` |
| Open admission | Open admission | Same places, in place of rate and GPA | `colleges.open_admission` |
| Rolling admission | Rolling admission | College page deadlines, in place of dates | `colleges.rolling_admission` |
| Vibe | The state's flagship land-grant R1 research university... | College page lead, map card | `colleges.vibe` |
| Housing | On-campus housing has room for about 12,427 students... | College page "Living there", compare | `colleges.housing` |
| Campus photo | Photo with "Photo: Jane Smith, CC BY-SA 4.0 · source" under it | College page gallery, map card (the first one) | `college_media` |
| Dorm room photo | None collected yet | College page gallery | `college_media` |
| Town photo | Ave Maria Oratory | College page gallery | `college_media` |
| Video tour | None collected yet | College page | `college_media` |
| Branch campuses | Kendall Campus, address and phone | College page "Other campuses" | `college_campuses` |
| Program names | Nursing (BSN) - Accelerated Second Degree BSN · 120 credits | College page degree rows, degree page campus cards | `college_programs` |
| Strength scores | Research: standout | Home strengths table, 12 public universities | `college_strengths` |
| Application deadline | Fall 2027 · Early decision, October 15, 2026 | College page "Getting in" | `college_deadlines` |
| Open house | Not shown yet | Promised by the open house email setting | `college_events` |
| Degrees offered | 134 degrees mapped here | College page, compare, saved | *computed* from `college_programs` |
| Miles from home | 162 mi from Sarasota | College facts, map list, plan, saved | *computed* from both locations |
| Drive line | an easy weekend drive | Map card | *computed* from miles |
| Cost paragraph | $6,380 a year in tuition for Florida residents... | College page "Paying for it" | *computed* from tuition and control |
| Admission paragraph | Admit rate 23% · avg GPA 4.4. Nothing here is a cutoff... | College page "Getting in" | *computed* from admissions and control |

### Degrees

| Data point | Example on screen | Where it shows | Stored in |
| --- | --- | --- | --- |
| Name | Nursing | Degree list and page, career page, plan, saved, search, college page | `degrees.name` |
| Credential | BSN | Next to every degree name | `degrees.credential_code` |
| Field | Health | Degree list kicker and filter, saved degrees grouping, college page | `fields.name` via `degrees.field_id` |
| Time to finish | 4 years, 8-18 months | Degree list and page, plan, saved, search, "Quickest to finish" sort | `degrees.duration_label`, plus min and max months |
| Why | The most direct high-paying degree in Florida... | Degree page lead, career page, plan | `degrees.why` |
| Graduate story | A quote, name, hometown, school and current job | Degree page "Someone who did it", hidden until a degree has a story | `degree_stories` |
| Careers it leads to | Nurse Practitioner, Registered Nurse | Degree list "Leads to", degree page, plan | `career_degree`, by title |
| Campuses offering it | 55 campuses | Degree list and page, map highlight, plan, saved, search | `college_programs` |
| Each school's version | UCF "Nursing (BSN) - Accelerated Second Degree BSN", 120 credits, online | Degree page campus cards, college page degree rows | `college_programs` |
| Pathways | Leads on to: Nursing (RN) AS | Degree page "Leads on to" and "Comes after" | `degree_pathways` |
| Typical pay | $59,100 to $163,400 | Degree list and page, plan, saved, "Highest pay" sort | *computed*: lowest and highest pay of its careers that have Florida pay, or Unknown |
| Campus count | 55 | Degree list, page, plan, saved | *computed* |
| Cost line | 4 years full-time. At the public campuses, in-state tuition runs... | Degree page, plan | *computed* from duration and campus tuition |
| Related degrees | If you like this, also look at | Degree page | *computed* from shared field and careers |

### Careers

| Data point | Example on screen | Where it shows | Stored in |
| --- | --- | --- | --- |
| Title | Registered Nurse | Careers table, career page, degree page, home featured jobs, search | `careers.title` |
| Description | Care for patients in hospitals, clinics... | Career page lead, degree page job rows | `careers.description` |
| Day on the job | Twelve-hour shifts, three days a week... | Career page "What the day is like" | `careers.day_description` |
| Pay low and high | $78,660 to $101,180, "$64,230 to $126,230 (US)" where only national pay exists, or "Not published" | Careers table, career page, degree page, home, search | `careers.pay_low`, `careers.pay_high` |
| Pay year and area | Typical pay in Florida (2025), or in the US | Career page | `careers.pay_year`, `careers.pay_area` |
| Median pay | $84,190 | Not printed; sorts home featured jobs | `careers.pay_median` |
| Outlook | High demand | Careers table and sort, career page, degree page, home, search | `outlooks.label` via `careers.outlook_id` |
| Outlook note | National outlook (FL data unpublished) | Career page, under the outlook | `careers.outlook_note` |
| Degrees that lead here | Nursing, Nursing +1 more | Careers table, career page "How you get there" | *computed* from `career_degree` |

### High schools

| Data point | Example on screen | Where it shows | Stored in |
| --- | --- | --- | --- |
| School name | Riverview High School | Register and settings pickers, account menu | `high_schools.name` |
| School town | Sarasota, FL | Pickers, settings | `high_schools.city` |
| School location | 27.3011, -82.5286 | Home marker on map, every miles figure | `high_schools.lat`, `high_schools.lon` |
| School count | 861 Florida high schools | Settings copy | *computed* |

### Students

| Data point | Example on screen | Where it shows | Stored in |
| --- | --- | --- | --- |
| First and last name | Maya, Delgado | Sign-up, settings, account menu | `users.first_name`, `users.last_name` |
| First name and initials | Maya, MD | Header account button | `users.first_name`, initials from both names |
| Email | maya.delgado@example.com | Settings, login | `users.email` |
| Password | Strength meter only | Register, login | `users.password` (hashed) |
| High school | Riverview High School | Settings, account menu | `users.high_school_id` |
| Graduating class | Class of 2028 | Account menu, settings | `users.grad_year` |
| Saved campuses | 4 | Account menu count, saved page, plan shortlist, save buttons | `saved_colleges` |
| Saved degrees | 7 | Account menu count, saved page, save buttons | `saved_degrees` |
| Plan degree | Nursing | Account menu, plan page, "This is my plan" buttons | `users.plan_degree_id` |
| Plan tasks done | 1 of 5 done | Plan checklist | `user_plan_tasks` |
| Email preferences | Deadlines on, digest off | Settings switches | `users.notify_deadlines`, `notify_open_houses`, `notify_digest` |

Three things on screen stay out of the database on purpose. The compare tray lives in the browser's session storage, the filters and sorts live in the page, and the home page hero counts (70 campuses, 1,153 degrees, 794 careers) are row counts.

## Relationships

```mermaid
erDiagram
    regions ||--o{ counties : groups
    counties ||--o{ colleges : hosts
    counties ||--o{ college_campuses : hosts
    counties ||--o{ high_schools : hosts
    sectors ||--o{ colleges : classifies
    colleges ||--o{ college_campuses : "has branch"
    colleges ||--o{ college_programs : offers
    degrees ||--o{ college_programs : "offered as"
    degrees ||--o{ career_degree : "leads to"
    careers ||--o{ career_degree : "reached by"
    outlooks ||--o{ careers : rates
    fields ||--o{ degrees : groups
    credentials ||--o{ degrees : "awarded by"
    degrees ||--o{ degree_pathways : "leads on to"
    degrees ||--o{ degree_stories : "told by"
    colleges ||--o{ college_strengths : "scored on"
    strength_metrics ||--o{ college_strengths : measures
    colleges ||--o{ college_media : "shown in"
    college_campuses |o--o{ college_media : "shown in"
    colleges ||--o{ college_deadlines : sets
    colleges ||--o{ college_events : hosts
    high_schools |o--o{ users : "attended by"
    degrees |o--o{ users : "is plan of"
    users ||--o{ saved_colleges : saves
    users ||--o{ saved_degrees : saves
    users ||--o{ user_plan_tasks : ticks
```

Colleges, degrees and careers meet through two join tables. Everything else is a lookup above them or a detail row below. Student tables only point into the catalog and never change it.

## Table definitions

Catalog rows keep readable string ids like `uf` and `nursing-bsn`, because those ids are already in every URL. Tables with hundreds of rows and no URLs (high schools, users) use auto-increment ids. Money is whole US dollars per year. Coordinates are `decimal(9,6)`, about 10 cm of precision.

### Lookup tables

#### sectors (new)

The three kinds of school. Replaces the `sectors` keys in `config/florida.php`. Colours stay in config, keyed by `sectors.id`, since they are styling.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 40 | no | PK | Matches the sector values in the real college file: state_university, state_college, private_college_university | state_university |
| label | string → VARCHAR | 40 | no |  | Full badge text | Public university |
| short_label | string → VARCHAR | 20 | no |  | Small badge text in lists | Public university |
| control | string → VARCHAR | 10 | no |  | `public` or `private`. Drives tuition wording | public |
| position | unsignedTinyInteger → TINYINT |  | no |  | Legend and filter order | 1 |

#### regions (new)

8 regions, used by the map filter. Each one is a group of whole counties.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 40 | no | PK | Slug | north-central |
| name | string → VARCHAR | 40 | no | unique | Display name | North Central |

#### counties (new)

Florida's 67 counties, each in one region. Campuses and high schools point here directly and get their region from it. The id is the FLDOE district number, which is also each county's school district, so the high school file joins on it directly.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | unsignedTinyInteger → TINYINT |  | no | PK | FLDOE district number, 1 to 67 in alphabetical order | 58 |
| name | string → VARCHAR | 40 | no | unique | County name | Sarasota |
| fips_code | char → CHAR | 5 | no | unique | Census code, for matching boundary and census data | 12115 |
| region_id | string → VARCHAR | 40 | no | FK regions | Region the county belongs to | southwest |

#### fields (new)

The 13 fields of study. The degree filter and the saved degrees grouping read from here.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 40 | no | PK | Slug | public-service |
| name | string → VARCHAR | 40 | no | unique | Display name | Public Service |
| position | unsignedTinyInteger → TINYINT |  | no |  | Sort order | 6 |

#### credentials (new)

The award a degree gives. Each degree has exactly one. Today `degrees.credential` packs several into one string, like `AS / BS`.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| code | string → VARCHAR | 12 | no | PK | Short code shown on screen | BSN |
| name | string → VARCHAR | 80 | no |  | Full name | Bachelor of Science in Nursing |
| level | string → VARCHAR | 20 | no |  | `certificate`, `associate` or `bachelor` | bachelor |
| typical_months | unsignedSmallInteger → SMALLINT |  | yes |  | Usual full-time length for this award | 48 |

#### outlooks (new)

Job outlook labels. The rank replaces the regex in `Careers.vue` that sorts by outlook.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 40 | no | PK | Slug | high-demand |
| label | string → VARCHAR | 40 | no |  | Display text | High demand |
| rank | unsignedTinyInteger → TINYINT |  | no |  | 0 is strongest. Very high demand 0, Constant openings 1, High demand 2, Growing 3, Steady 4, Competitive 5 | 2 |

#### strength_metrics (new)

The five columns of the home page strengths table. Replaces `strengths.metrics` in config.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 20 | no | PK | Slug | research |
| label | string → VARCHAR | 40 | no |  | Column header | Research & labs |
| note | string → VARCHAR | 255 | no |  | Header tooltip | Funded research, lab access, chances to work on a real study as an undergrad. |
| position | unsignedTinyInteger → TINYINT |  | no |  | Column order | 1 |

### Catalog tables

#### colleges (changed)

One row per campus. Splits the packed `admit` string into three columns, swaps the free-text city, region and type for foreign keys, and renames `students` so its meaning is obvious. Tuition splits into in-state and out-of-state, both with fees included, plus the year they're for.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 40 | no | PK | Slug used in `/colleges/{id}` | uf |
| name | string → VARCHAR | 120 | no |  | Full name | University of Florida |
| short_name | string → VARCHAR | 20 | no |  | Abbreviation for chips and the plan's visit task. Was `short` | UF |
| sector_id | string → VARCHAR | 40 | no | FK sectors | Kind of school. Was `type` | state_university |
| city | string → VARCHAR | 80 | no |  | Main campus town, display only | Gainesville |
| county_id | unsignedTinyInteger → TINYINT |  | no | FK counties | County the main campus is in. Region comes from here | 1 |
| street | string → VARCHAR | 120 | yes |  | Main campus street address | University of Florida (the file has no street number for UF) |
| zip | string → VARCHAR | 10 | yes |  |  | 32611 |
| phone | string → VARCHAR | 20 | yes |  | Main admissions or switchboard number | (352) 392-3261 |
| website_url | string → VARCHAR | 255 | yes |  | "Visit website" link on the college page | https://www.ufl.edu |
| lat | decimal → DECIMAL | 9,6 | no |  | Main campus latitude | 29.643600 |
| lon | decimal → DECIMAL | 9,6 | no |  | Main campus longitude | -82.354900 |
| enrollment | unsignedInteger → INT |  | yes |  | Total students. Null where no confident figure was found. Sets map dot size and the size filter. The real file says 60187 for UF. Was `students` | 55200 |
| undergrad_enrollment | unsignedInteger → INT |  | yes |  | Undergraduate students, the number a high schooler cares about | 41109 |
| setting | string → VARCHAR | 40 | yes |  | IPEDS locale: Large city, Midsize city, Small city, Suburban, Small town or Rural | Midsize city |
| tuition_in_state | unsignedInteger → INT |  | yes |  | Tuition plus required fees, full-time undergrad, dollars a year, Florida-resident rate. Sticker price for private schools. Was `tuition` | 6380 |
| tuition_out_of_state | unsignedInteger → INT |  | yes |  | Same at the non-resident rate. Equal to in-state for private schools | 28658 |
| tuition_year | string → VARCHAR | 7 | yes |  | Academic year both figures are for | 2025-26 |
| net_price_calculator_url | string → VARCHAR | 255 | yes |  | The school's net price calculator. Every school taking federal aid must publish one | UF's link, as listed in IPEDS |
| admit_rate | decimal → DECIMAL | 4,1 | yes |  | Percent admitted. Null for open admission | 23.0 |
| avg_gpa | decimal → DECIMAL | 3,2 | yes |  | Average weighted GPA of admitted students | 4.40 |
| open_admission | boolean → TINYINT(1) |  | no |  | True for open-admission schools, which today means the state colleges. Default false | false |
| rolling_admission | boolean → TINYINT(1) |  | no |  | True when the school reviews applications as they arrive and publishes no regular deadline. Default false | false |
| vibe | text → TEXT |  | no |  | One or two sentences on what the place is like | The state's flagship. Football Saturdays, research labs, a town that revolves around campus. |
| housing | text → TEXT |  | yes |  | Housing summary | Guaranteed first-year housing; most upperclassmen live in Midtown apartments. |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  |  | 2026-10-01 09:00:00 |

The screen text "Admit rate 23% · avg GPA 4.4" or "Open admission" gets rebuilt from the three admission columns.

#### college_campuses (new)

Branch campuses, from the `locations` list in the college file: 208 branches across 46 schools. The main campus stays on `colleges`, and the map shows only that, one dot per school. The college page lists the branches.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK |  | 1 |
| college_id | string → VARCHAR | 40 | no | FK colleges |  | usf |
| name | string → VARCHAR | 120 | no |  | Branch name without the college | St. Petersburg |
| street | string → VARCHAR | 120 | no |  |  | 140 7th Avenue South |
| city | string → VARCHAR | 80 | no |  | Town, display only | St. Petersburg |
| county_id | unsignedTinyInteger → TINYINT |  | no | FK counties |  | 52 |
| zip | string → VARCHAR | 10 | no |  |  | 33701 |
| phone | string → VARCHAR | 20 | yes |  |  | (727) 553-4873 |
| lat | decimal → DECIMAL | 9,6 | yes |  | Null when no geocoder knows the address | 27.764000 |
| lon | decimal → DECIMAL | 9,6 | yes |  |  | -82.635500 |
| position | unsignedTinyInteger → TINYINT |  | no |  | Display order | 1 |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  |  | 2026-10-01 09:00:00 |

#### degrees (changed)

One row per program of study. The credential string and the graduate story move to their own tables, and the course list is dropped. Length gets numbers next to the label, so sorting by quickest to finish stops parsing text.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 40 | no | PK | Slug used in `/degrees/{id}` | nursing-bsn |
| name | string → VARCHAR | 120 | no |  | Program name | Nursing |
| field_id | string → VARCHAR | 40 | no | FK fields | Field of study | health |
| credential_code | string → VARCHAR | 12 | no | FK credentials | The one award this degree gives | BSN |
| duration_label | string → VARCHAR | 40 | yes |  | Time to finish as shown | 4 years |
| duration_min_months | unsignedSmallInteger → SMALLINT |  | yes |  | Shortest full-time route | 48 |
| duration_max_months | unsignedSmallInteger → SMALLINT |  | yes |  | Longest full-time route | 48 |
| why | text → TEXT |  | no |  | Why someone would pick it | The most direct high-paying degree in Florida. Clinical rotations start early and hospitals hire before you graduate. |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  |  | 2026-10-01 09:00:00 |

#### careers (changed)

One row per job. Outlook becomes a foreign key plus an optional note, and `fl_median` and `day` get clearer names. Pay comes from the federal Occupational Employment and Wage Statistics survey for Florida, matched on `soc_code`. The typical range shown on screen is the middle half of Florida workers in that job.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | string → VARCHAR | 40 | no | PK | Slug used in `/careers/{id}` | rn |
| title | string → VARCHAR | 120 | no |  | Job title | Registered Nurse |
| soc_code | char → CHAR | 7 | no | unique | BLS occupation code. One per career | 29-1141 |
| pay_low | unsignedInteger → INT |  | yes |  | 25th percentile Florida pay, dollars a year. The four pay columns are null together where BLS publishes no Florida annual wage | 59100 |
| pay_median | unsignedInteger → INT |  | yes |  | 50th percentile. Was `fl_median` | 79900 |
| pay_high | unsignedInteger → INT |  | yes |  | 75th percentile | 110300 |
| pay_year | unsignedSmallInteger → SMALLINT |  | yes |  | Survey year. Lets the UI say "Florida pay, May 2025" instead of "estimates" | 2025 |
| pay_area | char → CHAR | 2 | yes |  | FL, or US where BLS has no Florida wage | FL |
| outlook_id | string → VARCHAR | 40 | yes | FK outlooks | Hiring outlook | high-demand |
| outlook_note | string → VARCHAR | 60 | yes |  | Qualifier shown after the label | on Space Coast |
| description | text → TEXT |  | no |  | What the job is | Care for patients in hospitals, clinics, schools, or homes. Floridians retire here, which keeps demand permanently high. |
| day_description | text → TEXT |  | no |  | What a working day is like. Was `day` | Twelve-hour shifts, three days a week is common. |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  |  | 2026-10-01 09:00:00 |

#### high_schools (changed)

The schools students pick at registration. Each one gains its county, and FLDOE's own school id becomes a unique key so reseeding never changes a school's `id`.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK | Stays the same across reseeds | 87 |
| district_number | unsignedTinyInteger → TINYINT |  | no | unique with school_number | FLDOE district. Not a county FK, because districts 81, 85 and 86 are college-run schools | 58 |
| school_number | char → CHAR | 4 | no | unique with district_number | FLDOE school number within the district. Alone it repeats across districts | 0021 |
| name | string → VARCHAR | 120 | no |  | School name | Riverview High School |
| city | string → VARCHAR | 80 | no |  | Town, display only | Sarasota |
| county_id | unsignedTinyInteger → TINYINT |  | no | FK counties | Same as district_number for districts 1 to 67. Schools in 81, 85 and 86 take their town's county | 58 |
| lat | decimal → DECIMAL | 9,6 | no |  | School latitude. The house marker for its students | 27.301100 |
| lon | decimal → DECIMAL | 9,6 | no |  | School longitude | -82.528600 |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  |  | 2026-10-01 09:00:00 |

### Link and detail tables

#### college_programs (new, replaces college_degree)

Each college's own version of a degree, and the many-to-many link between colleges and degrees. One college can list several programs for one degree, such as UCF's traditional and accelerated nursing tracks. In Laravel, `$college->degrees()` and `$degree->colleges()` both run through this table and return each row once.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK |  | 1 |
| college_id | string → VARCHAR | 40 | no | FK colleges |  | ucf |
| degree_id | string → VARCHAR | 40 | no | FK degrees |  | nursing-bsn |
| name | string → VARCHAR | 160 | no |  | As the school names it, including any track | Nursing (BSN) - Accelerated Second Degree BSN |
| credential | string → VARCHAR | 80 | no |  | As the school prints it | BSN |
| department | string → VARCHAR | 120 | yes |  | School or college within the university | College of Nursing |
| credits | unsignedSmallInteger → SMALLINT |  | yes |  | Credit hours to graduate | 120 |
| url | string → VARCHAR | 255 | yes |  | The program page | https://www.ucf.edu/degree/nursing-bsn/ |
| description | text → TEXT |  | yes |  | A 1 or 2 sentence summary of what you study and what it prepares you for, written from the school's program page. Null shows Unknown |  |
| online | boolean → TINYINT |  | yes |  | Fully online. Null when the school's file doesn't say | false |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  |  | 2026-10-01 09:00:00 |

#### career_degree (position dropped)

Which careers a degree leads to. The app lists them by title.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| degree_id | string → VARCHAR | 40 | no | PK, FK degrees |  | nursing-bsn |
| career_id | string → VARCHAR | 40 | no | PK, FK careers |  | rn |

#### degree_pathways (new)

Routes from one degree to the next, like the 2+2 transfer from a state college AA to a university BS. The degree page uses this to say "Start with the AA at a state college, then transfer."

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| from_degree_id | string → VARCHAR | 40 | no | PK, FK degrees | The first degree | it-security-cert |
| to_degree_id | string → VARCHAR | 40 | no | PK, FK degrees | The degree it leads to | it-security-as |
| note | string → VARCHAR | 255 | yes |  | One line on how the step works | An AA from any Florida College System school guarantees a place at a state university. |

A degree can't lead to itself. Validation checks that `from_degree_id` and `to_degree_id` differ.

#### degree_stories (new)

"Someone who did it" on the degree page. Replaces the `story` JSON column. 21 of the 32 degrees have one. The page shows the lowest `position`, so a degree can hold more than one later. The "UCF '23" line comes from `college_id` and `grad_year`.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK |  | 1 |
| degree_id | string → VARCHAR | 40 | no | FK degrees |  | nursing-bsn |
| person_name | string → VARCHAR | 80 | no |  | First name and initial | Ana O. |
| hometown | string → VARCHAR | 80 | no |  | Where they grew up, as quoted | Ocala |
| college_id | string → VARCHAR | 40 | yes | FK colleges | Where they studied | ucf |
| grad_year | unsignedSmallInteger → SMALLINT |  | yes |  | Year they finished | 2023 |
| quote | text → TEXT |  | no |  | Their words | I was scared of the science classes. Turns out you learn them by doing them. |
| current_role | string → VARCHAR | 160 | no |  | What they do now | ICU nurse at AdventHealth Orlando |
| position | unsignedTinyInteger → TINYINT |  | no |  | Lowest is shown | 0 |

#### college_strengths (new)

The home page strengths table, one score per campus per metric. Replaces `strengths.scores` in config. Only the 12 public universities have rows.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| college_id | string → VARCHAR | 40 | no | PK, FK colleges |  | uf |
| metric_id | string → VARCHAR | 20 | no | PK, FK strength_metrics |  | research |
| score | unsignedTinyInteger → TINYINT |  | no |  | 1 fair, 2 solid, 3 strong, 4 standout | 4 |

#### college_media (new)

Campus, dorm and town photos and the video tour. Files live on local public storage on a developer's machine and in the Laravel Cloud bucket when hosted, chosen by `FILESYSTEM_DISK`. Each row stores the Laravel disk name and the object key, never a full URL, so moving buckets or adding a CDN means changing `AWS_URL`, not the data. `CollegeMedia::url()` gives a site-relative `/storage/...` path for a local disk, joins `AWS_URL` and the key for S3, and returns null when the file can't be served, so the page shows its placeholder.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK |  | 1 |
| college_id | string → VARCHAR | 40 | no | FK colleges |  | uf |
| college_campus_id | unsignedBigInteger → BIGINT |  | yes | FK college_campuses | The branch campus shown. Null for the main campus |  |
| kind | string → VARCHAR | 20 | no |  | `campus`, `dorm`, `town` or `video` | campus |
| disk | string → VARCHAR | 20 | yes |  | Laravel filesystem disk: `public` locally, the Cloud bucket's disk name when hosted, null for an external video | public |
| path | string → VARCHAR | 255 | yes | unique with disk | Object key in the bucket, shaped `media/{college_id}/{kind}-{n}.jpg`. Null for an external video | media/uf/campus-0.jpg |
| external_url | string → VARCHAR | 255 | yes |  | YouTube link for a video tour. Set instead of `disk` and `path` | https://www.youtube.com/watch?v=dQw4w9WgXcQ |
| mime_type | string → VARCHAR | 60 | yes |  | Content type of an uploaded file | image/jpeg |
| size_bytes | unsignedBigInteger → BIGINT |  | yes |  | Size of an uploaded file. BIGINT because a video tour can pass 4 GB | 482113 |
| width | unsignedSmallInteger → SMALLINT |  | yes |  | Pixels. Lets the page reserve space so the layout doesn't jump while images load | 2400 |
| height | unsignedSmallInteger → SMALLINT |  | yes |  | Pixels | 1600 |
| alt_text | string → VARCHAR | 255 | yes |  | Image description. Null for video | Century Tower above the Plaza of the Americas |
| caption | string → VARCHAR | 120 | yes |  | What the photo shows | Century Tower |
| credit | string → VARCHAR | 120 | yes |  | Photographer or owner, as the licence asks. Required for CC BY and CC BY-SA; optional for CC0 and public domain; null for video | Jane Smith |
| license | string → VARCHAR | 40 | yes |  | `CC0`, `Public domain`, `CC BY 4.0`, `CC BY-SA 3.0` and so on, or `Permission`. Null for video | CC BY-SA 4.0 |
| license_url | string → VARCHAR | 255 | yes |  | The licence text. Null for `Permission` and video | https://creativecommons.org/licenses/by-sa/4.0/ |
| source_url | string → VARCHAR | 255 | yes |  | Where the file came from | https://commons.wikimedia.org/wiki/File:Century_Tower.jpg |
| permission_note | string → VARCHAR | 255 | yes |  | For `Permission` rows, who said yes and when. Keep the email itself | Email from Rollins marketing, 2026-12-03 |
| position | unsignedTinyInteger → TINYINT |  | no |  | Order within a kind. The lowest `campus` row is the cover photo | 0 |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  | When it was added | 2026-11-21 10:30:00 |

Every row has either `disk` and `path` or `external_url`, never both and never neither, and only `video` rows use `external_url`. The source file keeps that rule and the seeder sets `disk` only for rows with a file. No video tours are collected yet; when they are, embed them with the privacy-friendly `youtube-nocookie.com` player.

A college can have any number of photos of each kind. Each photo shows its credit and licence underneath, and the `/credits` page lists them all, linked from the footer. Use only CC0, public domain, CC BY and CC BY-SA files, or photos the college gave written permission for. A college with no photos shows a placeholder.

Deleting a row in the admin or by reseeding leaves its file in the bucket, since a reseed rebuilds these rows from `college-media.json`, which points at the same files. Only an Eloquent delete of the model removes the file too.

#### college_deadlines (new)

Application deadlines. The deadline email setting and the plan's "note application deadlines" task both assume this exists. The student's graduating class picks which entry year applies.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK |  | 1 |
| college_id | string → VARCHAR | 40 | no | FK colleges |  | uf |
| entry_term | string → VARCHAR | 10 | no |  | `fall`, `spring` or `summer` | fall |
| entry_year | unsignedSmallInteger → SMALLINT |  | no |  | Year the student would start | 2028 |
| kind | string → VARCHAR | 30 | no |  | `early_decision`, `early_action`, `priority`, `regular` or `final`, the last date to apply | early_action |
| label | string → VARCHAR | 60 | yes |  | The college's own name for the date, or which round it is | Standard deadline |
| due_on | date → DATE |  | no |  | Deadline | 2027-11-01 |
| source_url | string → VARCHAR | 255 | yes |  | Admissions page the date came from | https://admissions.ufl.edu |

#### college_events (new)

Open houses and campus visit days, for the open house email setting.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK |  | 1 |
| college_id | string → VARCHAR | 40 | no | FK colleges |  | uf |
| kind | string → VARCHAR | 20 | no |  | `open_house` or `visit_day` | open_house |
| title | string → VARCHAR | 120 | no |  | Event name | Fall Preview Day |
| starts_at | dateTime → DATETIME |  | no |  | Start, Florida local time | 2027-10-16 09:00:00 |
| ends_at | dateTime → DATETIME |  | yes |  | End | 2027-10-16 14:00:00 |
| url | string → VARCHAR | 255 | yes |  | Sign-up page | https://admissions.ufl.edu/visit |

### Student tables

#### users (changed)

Laravel's users table plus the student profile. The two JSON columns become a table and three booleans, and the hometown override goes away.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| id | id → BIGINT |  | no | PK |  | 1 |
| first_name | string → VARCHAR | 100 | no |  | First name. Was one `name` column | Maya |
| last_name | string → VARCHAR | 100 | no |  | Last name | Delgado |
| email | string → VARCHAR | 255 | no | unique | Login and email address | maya.delgado@example.com |
| email_verified_at | timestamp → TIMESTAMP |  | yes |  | Laravel default, unused today |  |
| password | string → VARCHAR | 255 | no |  | Bcrypt hash | $2y$12$... |
| is_admin | boolean → TINYINT(1) |  | no |  | Can open the admin pages. Default false | false |
| terms_accepted_at | timestamp → TIMESTAMP |  | yes |  | When they agreed to the Terms and confirmed they're 13 or older | 2026-11-26 10:00:00 |
| remember_token | string → VARCHAR | 100 | yes |  | Laravel "remember me" |  |
| high_school_id | foreignId → BIGINT |  | yes | FK high_schools, null on delete | Required at registration. Nullable so deleting a school doesn't delete students | 87 |
| grad_year | unsignedSmallInteger → SMALLINT |  | yes |  | Graduating class. Was a 4-character string | 2028 |
| plan_degree_id | string → VARCHAR | 40 | yes | FK degrees, null on delete | The one degree the plan is built around | nursing-bsn |
| notify_deadlines | boolean → TINYINT(1) |  | no |  | Application deadline emails. Default true | true |
| notify_open_houses | boolean → TINYINT(1) |  | no |  | Open house emails. Default true | true |
| notify_digest | boolean → TINYINT(1) |  | no |  | Monthly email. Default false | false |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  |  | 2026-10-01 09:00:00 |

A student's home is their high school's coordinates. The map puts the house marker there, and every miles figure starts from it.

#### saved_colleges (unchanged)

The student's campus shortlist. `created_at` gives the order.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| user_id | foreignId → BIGINT |  | no | PK, FK users |  | 1 |
| college_id | string → VARCHAR | 40 | no | PK, FK colleges |  | usf |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  | When it was saved | 2026-10-02 18:41:00 |

#### saved_degrees (unchanged)

The student's saved degrees.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| user_id | foreignId → BIGINT |  | no | PK, FK users |  | 1 |
| degree_id | string → VARCHAR | 40 | no | PK, FK degrees |  | nursing-bsn |
| created_at, updated_at | timestamps → TIMESTAMP |  | yes |  | When it was saved | 2026-10-02 18:43:00 |

#### user_plan_tasks (new)

Which plan checklist items the student has ticked, and under which plan degree. Replaces the `plan_done` JSON column. A row means done. Switching plans shows the new plan's ticks, and switching back restores the old ones. `test` and `apply` are about the student rather than the degree, so they count as done if ticked under any plan. The five task texts stay in `Plan.vue` because they're written around the plan degree.

| Column | Type | Length | Null | Key | Description | Sample |
| --- | --- | --- | --- | --- | --- | --- |
| user_id | foreignId → BIGINT |  | no | PK, FK users |  | 1 |
| degree_id | string → VARCHAR | 40 | no | PK, FK degrees, cascade on delete | The plan degree when it was ticked | nursing-bsn |
| task | string → VARCHAR | 20 | no | PK | `test`, `visit`, `courses`, `talk` or `apply` | visit |
| completed_at | timestamp → TIMESTAMP |  | no |  | When it was ticked | 2026-10-05 16:12:00 |

## Gaps and decisions

Most of the work is splitting packed strings and JSON into columns. Nothing the UI shows is lost, and every screen string can be rebuilt from the new columns.

### Changes from the current schema

| Today | Proposed | Why |
| --- | --- | --- |
| `colleges.admit` "Admit rate 23% · avg GPA 4.4" | `admit_rate`, `avg_gpa`, `open_admission` | Lets you sort and filter by selectivity, and fixes typos in one place |
| `colleges.type`, `region` strings | `sector_id`, and `county_id` with region through the county | A typo today makes a new filter option |
| `config/florida.php` sectors and strengths | `sectors`, `strength_metrics`, `college_strengths` | Data that changes on reseed shouldn't live in config |
| `degrees.credential` "AS / BS" | `credential_code` + `degree_pathways` | Each campus links to the award it actually gives |
| `degrees.years` "8-18 months" | `duration_label` + min and max months | `yearsNum()` parses text today to sort and price |
| `degrees.courses` JSON | Dropped | Nothing filled it, and only one page section showed it |
| `degrees.story` JSON | `degree_stories` | Editable rows, and the story links to a real campus |
| `careers.growth` free text | `outlook_id` + `outlook_note` | The outlook sort uses a regex on the label today |
| `high_schools` without a county | `county_id` | Gives each school a region |
| `users.home_override` town name | dropped | Home is always the student's high school |
| `users.plan_done`, `users.notify` JSON | `user_plan_tasks`, three booleans | Queryable. Needed to find who gets which email |
| `users.grad_year` string(4) | SMALLINT | It's a number, and deadlines compare against it |

### Decisions

| Decided | Decision | Consequence |
| --- | --- | --- |
| 2026-11-21 | **One credential per degree, with pathways.** Each degree row carries a single `credential_code`, and colleges link to the exact degree they award. | The 8 degrees with combined credentials (AA / BS, AS / BS, AS / Certificate, AS / BFA, BA / BS) split into about 16 rows. `degree_pathways` keeps the 2+2 routes visible. Split degrees get new ids (`busadmin` becomes `busadmin-aa` and `busadmin-bs`), so saved degrees and plans on the old ids need moving to one of the new ones. |
| 2026-11-21 | **Campus media lives in S3.** Rows store a disk and path, or a YouTube link for video tours. | The photo files stay out of git. `AWS_URL` sets the public address. |
| 2026-11-25 | **Photos use local disk locally and S3 when hosted.** `MEDIA_DISK` picked the disk (`public` or `s3`); since 2026-11-26 it's `FILESYSTEM_DISK` and the seeder writes it on each row. | Local photos work without AWS. The tests use `s3` with a fake `AWS_URL`, so they don't need the image files. |
| 2026-11-21 | **Region comes from the county.** A new counties table holds each county's region, and campuses and high schools point at counties. Colleges lose region_id. | High schools get a region for free. The FLDOE file has three districts that aren't counties (81 TSC, 85 MDC Charters, 86 PHSC K12), so those schools take the county of their town instead. |
| 2026-11-21 | **No towns table. Home is the high school.** Colleges, branch campuses and high schools keep the town as plain text for display and link to their county. The Settings hometown override goes away, and the house marker sits on the student's school. | No 275-town list to build, geocode and keep matched. Distances for a student who lives far from their school are off by that gap. Settings.vue and SettingsController drop the override when they're rewritten. |
| 2026-11-21 | **Eight regions instead of 11, all named by direction.** Northwest (the Panhandle), North Central and Northeast across the top. West Central (Tampa Bay), Central (Orlando to Sebring) and East Central (Daytona and the Space Coast) through the middle. Southwest and Southeast below. Every county belongs to one. | Tampa Bay, Space Coast, Heartland and Treasure Coast go away as names. Heartland folds into Central and Treasure Coast into Southeast. Southeast holds 16 of the 70 colleges and Central 15. The prototype's 44 colleges use the new names too, so the map filter shows the 8 today. |
| 2026-11-21 | **Bring in the real college file's extra fields.** Colleges gain street, ZIP, phone, website, and undergrad enrollment. Branch campuses get a college_campuses table. | The college page gets an address block and a website link, which the UI doesn't show yet. |
| 2026-11-21 | **High schools are keyed on FLDOE's id.** `high_schools` gains `district_number` and `school_number`, unique together. Seeders upsert on that pair. | A school's `id` never changes on reseed, so `users.high_school_id` stays valid. Schools that drop out of a later FLDOE file stay in the table so students keep their school. |
| 2026-11-21 | **Wages come from BLS data for Florida.** `careers` gains `soc_code` (unique) and `pay_year`. Low, median and high are the 25th, 50th and 75th percentiles. Outlook stays hand-set. | Refreshing pay each year becomes a lookup by code. Each career maps to exactly one code, so a title that spans several codes gets narrowed. The sample pay figures above are BLS May 2025 Florida figures. |
| 2026-11-21 | **Two tuition figures, fees included, with the year.** `tuition_annual` becomes `tuition_in_state` and `tuition_out_of_state`, both tuition plus required fees for a full-time undergrad. `tuition_year` and `net_price_calculator_url` are added. Average net price is skipped for now. | Most schools publish both rates. Private schools charge one price, so both columns match. The UI can show the year next to every price, and the degree page's "use the net-price calculator" advice becomes a link. |
| 2026-11-21 | **Plan progress is kept per degree.** `user_plan_tasks` gains `degree_id`, and the key becomes (user_id, degree_id, task). `bright` and `apply` count as done under any plan. | Switching plans never loses progress, which matches the plan page's promise that picking one doesn't lock anything in. Ticks for a degree go only if the degree leaves the catalog. |
| 2026-11-21 | **Media, deadlines and events are gathered by hand.** Campus and town photos come from Wikimedia Commons, with the credit line in `credit`. Dorm photos need the school's permission. Video tours are YouTube links from each school's official channel, stored in `external_url`. Deadlines come from each admissions page once a year, with the page in `source_url`. Open houses wait until the open house emails exist. | No schema change. `college_events` stays empty for now. The 28 state colleges are open admission, so their deadlines are term start dates and go fast. |
| 2026-11-22 | **A degree's careers are listed by title, with no cap.** `career_degree` drops `position`. | Order only mattered while each degree was capped at 6 careers. The crosswalk gives 36 degrees more than 6, up to 30, so a short preview such as the plan page's "Leads to" line should trim the list itself. Careers with no degree stay in the catalog on purpose: they are jobs that don't need a college degree. |
| 2026-11-22 | **Enrollment and career pay can be blank.** `enrollment`, `undergrad_enrollment` and the four `careers` pay columns are nullable. | 48 careers have no published Florida wage. A null shows as Unknown, or "Not published for Florida" for pay, where a 0 would print "0 students". All 70 colleges have enrollment now. Pay ranges and the "Highest pay" sort skip careers without pay. |
| 2026-11-22 | **A college can have several deadlines of one kind.** `college_deadlines` gains `label` and the kinds `early_decision` and `final`, and the unique key adds `due_on`. | Rollins, Stetson and Miami run two early decision rounds. Many universities add a last date after regular decision, which they call "Final Deadline" or "Rolling Admission". |
| 2026-11-22 | **Programs replace the college_degree pivot.** `degrees` is the generic list students browse, such as Nursing BSN. `college_programs` holds each school's own version and is the link between colleges and degrees, so there is no separate pivot. | A pivot next to it would store "UCF offers nursing" twice, and the two would drift. The degree page loses its hand-set college order; sort by distance or name instead. Count colleges per degree with `withCollegesCount()`, since a plain `withCount` counts programs. |
| 2026-11-22 | **A degree is a major plus a credential.** Tracks and concentrations roll up into their major, and names are normalized across schools. | 423 degrees from 1,906 programs at 14 colleges. The credential is the family a student knows (BS), and the program keeps the school's exact letters (B.S.E.E.). Six codes were added: BBA, BM, BArch, BAS, BGS and BDes. |
| 2026-11-22 | **Courses are dropped for now.** The `degree_courses` table, its model and the "Classes you would take" section on the degree page are gone. | No degree had a course list, and filling one for 423 degrees is a lot of data for one page section. Credits stay on each program in `college_programs.credits`. Add a table back if the section returns. |
| 2026-11-22 | **State college degrees follow the state program list.** AS and certificate degrees are the Florida DOE program inventory's programs, the AA is one degree with each college's pathways as programs, and certificates under 12 credits are left out. | The inventory gives each program a standard name, a federal CIP code for career links, a length, and the AS each certificate feeds, which fills `degree_pathways`. Every Florida certificate kind shares the `Certificate` code, and an apprenticeship is its own degree. |
| 2026-11-21 | **One Certificate credential.** It covers both the career certificate and the college credit certificate. | The same program can be either kind at different schools, so splitting would duplicate degree rows. `degree_pathways` shows which certificates lead into a degree. Split it if technical colleges are added. |
| 2026-11-21 | **Required columns stay required. The data files get filled before loading.** Seeders only read and reshape data. | docs/data-sources.md in the repo lists every gap by table and source file. The 26 schools missing from the prototype need ids, coordinates and the descriptive fields. |
| 2026-11-23 | **A fact we can't find is null and shows as Unknown.** Any value we look up, such as tuition, GPA, enrollment, deadlines, pay, a program link or a branch campus point, is nullable. The seeders load null rather than a guess, and the UI shows "Unknown" in its place instead of hiding the row. Names, ids, links between tables and the main campus point stay required, since a college can't be listed or mapped without them. | Every page that shows one of these fields needs an Unknown state. Where we know why a value is missing, the page says so instead: "Open admission" for GPA and admit rate, "Rolling admission" for deadlines, and "Not published for Florida" for pay. |
| 2026-11-25 | **First and last name are separate.** `users.name` becomes `first_name` and `last_name`, both required at sign-up and editable in settings. | The header greets by first name and shows initials from both. `User::name` still returns the full name. |
| 2026-11-25 | **Program descriptions are our summaries.** Every program gets a plain 1 or 2 sentence summary in one style, written from the college's own text or program page, instead of the college's mixed marketing and catalog copy. | Consistent and readable for a 16-year-old. No credits, pay or marketing claims in the text. AA pathways share the college's general AA summary. |
| 2026-11-25 | **The shared catalog carries list data only.** Degree `why` text and career descriptions come from the degree, career and plan pages' own props, and each college's photos, programs, branches and deadlines from its page. | The first download fell from 196 KB to 83 KB gzipped. Search scores career descriptions from the database. |
| 2026-11-25 | **Demo users live in a source file.** `demo-users.json` replaces the hard-coded demo student in `DatabaseSeeder`. Schools are matched on FLDOE district and school number, never name. | Two schools are called Riverview High School. `DemoUserSeeder` runs everywhere but production. |
| 2026-11-27 | **The plan shows test scores and the national test calendar.** Each college has a `test_policy` (required, optional or not needed), shown on its page. The plan's first task is now "Get an SAT, ACT or CLT score" in place of "Check your Bright Futures eligibility". A Test scores section says which of the student's campuses need a score and lists the SAT, ACT and CLT dates still open for registration, through August 31 of their graduation year. Each date is marked by whether its scores come out before the student's earliest deadline at a campus that takes scores. Test dates live in `test_dates`, kept in the admin. | Most state colleges don't need a score, but Bright Futures does, so a blanket "take the SAT" is wrong for some students and too vague for the rest. The registration deadline is the date students miss, so it leads each row. Nothing is estimated: a deadline or score date the test makers haven't published shows as "not out yet". |
| 2026-11-27 | **Browse lists keep their place in the URL.** Careers keeps its sort, direction and rows loaded (`/careers?sort=pay&show=90`), and Degrees its field, sort and rows (`/degrees?field=health&sort=pay&show=48`), through `useListState`, which updates the URL without a request. The item opened last is highlighted for a moment on the way back. | Back from a career or degree used to start the list over. With the rows in the URL, Back, refresh and shared links return to the same spot, and Inertia restores the scroll position. "Load more" stays, since it suits phones and the whole list is already in the browser. |
| 2026-11-26 | **Hosted photos live in a Laravel Cloud bucket, and the app runs on PHP 8.5.** The bucket (Cloudflare R2, public) replaces the S3 plan. Cloud attaches it as the default disk and sets `FILESYSTEM_DISK` to its name; photos live on the default disk, so there's no separate setting. On Cloud, Laravel builds the disk from `LARAVEL_CLOUD_DISK_CONFIG`; `app:upload-media --bucket --endpoint --key --url` builds the same disk on a laptop from a bucket access key to push the staging photos. Local development, Cloud and the tests all run PHP 8.5. | One provider for hosting, database and photos, with no IAM or bucket policy to manage. The Privacy Policy names Laravel Cloud and Cloudflare instead of Amazon. |
| 2026-11-26 | **Open and rolling admission change what a college page says, not just a label.** A college with no dated deadlines shows "When to apply" guidance instead of "Unknown": open admission means apply a few months before the term, rolling means applications are read as they arrive. The plan's last step becomes "Apply a few months before the term" when every campus for the degree is open admission. The admin refuses an admit rate or GPA on an open-admission college, and the dashboard doesn't count these colleges as missing deadlines. | Open-admission state colleges have no competitive deadline to publish, so Unknown was misleading. Warner is rolling, confirmed by the site owner on 2026-11-26. |
| 2026-11-26 | **US pay where Florida's isn't published.** 42 careers with no BLS Florida annual wage get the national May 2025 figures, marked `pay_area` US and labeled "(US)" or "in the US" wherever they show. Degree pay ranges and the homepage's featured jobs use Florida pay only. 4 performing jobs BLS pays by the hour get Florida hourly pay times 2,080, rounded to $100 and marked "est.", with a note that many in them don't work full-time (`pay_hourly`). Legislators and fishing and hunting workers have no BLS wage and say "Not published". | A student looking at web development or mathematics sees a real number, and never mistakes it for Florida pay. |
| 2026-11-26 | **Every page sends its own preview in the first HTML.** Controllers attach a title, description and canonical link through `->meta(Seo::...)`, which the root view prints along with Open Graph tags and `public/images/share.png`. `/sitemap.xml` lists every college, degree and career page, and `/robots.txt` points to it and keeps crawlers out of account pages. | Pages render in the browser, but link previews read only the first HTML. College descriptions are built from the data; degree and career ones are their own `why` and description text, clipped at a word. The share image's source is `resources/images/share-card.html`, with its counts typed in. |
| 2026-11-26 | **Repeated tries are limited.** Five wrong passwords for one email from one network lock that login for a minute. Sign-in, sign-up and the password reset forms allow 20 tries a minute per network. Changing your password or deleting your account allows 6 password checks a minute per account. | Stops password guessing, including against admin accounts. The network limit is loose because a whole school can share one IP. Counts live in the cache, so production needs a shared cache store (the database store works). |
| 2026-11-26 | **Reminder emails: deadlines and open houses, no digest yet.** A daily run at 8am Eastern emails each student once per kind. Deadline reminders go 14 and 3 days before a deadline at a saved college, only for the student's class (fall or summer of their graduation year, or the spring after). Students with no class get every deadline. Open houses at saved colleges go a week ahead. `sent_notifications` stops repeats. Every email ends with a signed link to turn that kind off, and carries List-Unsubscribe headers. | The site doesn't track what changed month to month, so the digest switch is hidden until it has something to say. The server needs cron running `php artisan schedule:run` every minute. Open house emails start once events are added in the admin. |
| 2026-11-26 | **Accounts are for 13 and older, and students can delete their own.** Sign-up requires ticking "I'm 13 or older and agree to the Terms and Privacy Policy", recorded in `users.terms_accepted_at`. Settings deletes the account with its saved lists and plan. The Privacy Policy and Terms live at /privacy and /terms, with the operator and contact in `config/legal.php`. Fonts ship with the site. | Keeps COPPA's parental consent rules out of scope. Google Fonts would have sent every visitor's IP address to Google. The policy promises logs and backups gone within 30 days and an off switch in every email, so hosting and email have to keep those promises. |
| 2026-11-25 | **Admins are a flag on users.** `users.is_admin` opens `/admin`: a dashboard of user and data stats, and add, edit and delete pages for every table. Admin edits change the database only. | One kind of account keeps sign-in simple. Reseeding replaces catalog edits with the files in `docs/source-data`, so a change that should last goes in the file too. Users, saved lists and plan tasks aren't reseeded and keep admin edits. |
| 2026-11-24 | **Every photo carries its licence.** `college_media` gains `license`, `license_url`, `source_url`, `permission_note`, `caption` and `college_campus_id`. Allowed: CC0, public domain, CC BY, CC BY-SA, or the college's written permission. The cover is the lowest `campus` row. | Each photo can print its own credit, as the licences require. Branch campuses can have photos. A college with no photos shows a placeholder instead of needing one before loading. |

### Open questions

None. Every question raised so far has a decision above.
