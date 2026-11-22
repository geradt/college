# Data sources

This tracks where every table gets its data and what each source file is still missing. The goal is to fill every gap in the source files before the seeders run, so the seeders only read and reshape data and never invent it.

The schema is in [database.md](database.md). This file covers the 25 app tables and skips Laravel's own (sessions, cache, jobs).

## Status key

| Status | Meaning |
| --- | --- |
| **Ready** | Every row has this value in the source file. |
| **Partial** | Some rows have it. The notes say which. |
| **Missing** | The field is in the file but still `null` or empty. Fill it before loading. |
| **Derive** | The seeder computes it from other values, so the file doesn't need it. |
| **Deferred** | Not needed for the first load. The table starts empty. |

## Source files

Every file is in `docs/source-data/`. Each one has a `notes` list explaining where its values came from and what's still open. The files generated for the data load also have a `fields` object that says what goes in each field. A blank field is `null`, and an empty list is `[]`.

| File | Feeds | Rows |
| --- | --- | --- |
| `colleges.json` | `colleges`, `college_campuses` | 70 colleges, 25 branch campuses |
| `high-schools.json` | `high_schools` | 862 schools |
| `sectors.json` | `sectors` | 3 |
| `regions.json` | `regions` | 8 |
| `counties.json` | `counties` | 67 |
| `fields.json` | `fields` | 13 |
| `credentials.json` | `credentials` | 14 |
| `outlooks.json` | `outlooks` | 6 |
| `strength-metrics.json` | `strength_metrics` | 5 |
| `degrees.json` | `degrees`, `career_degree`, `degree_pathways`, `degree_courses`, `degree_stories` | 423 degrees |
| `college-programs.json` | `college_programs` | 1,906 programs at 14 colleges |
| `careers.json` | `careers` | 36 |
| `college-strengths.json` | `college_strengths` | 12 universities |
| `college-media.json` | `college_media` | 70 colleges |
| `college-deadlines.json` | `college_deadlines` | 70 colleges |

The college and high school files are real data from FLBOG, FLDOE and ICUF. The degree and program files come from the per-college majors files in `~/Code/colleges`, which cover 14 colleges so far. The rest were started from the design prototype in `database/data/florida.json` and from `config/florida.php`. From those, they keep only names, ids and the app's own labels. The prototype's facts and copy were written for design review, so those fields start blank. The prototype stays in the repo as a reference and gets deleted once the seeders read these files.

The detail files (`college-strengths.json`, `college-media.json`, `college-deadlines.json`) and `college-programs.json` name a college by its `name` in the colleges file, because college ids are still blank. The seeder maps names to ids.

## Summary

Seeders have to load the tables in this order because of foreign keys.

| # | Table | Rows | Status |
| --- | --- | --- | --- |
| 1 | `sectors` | 3 | Ready |
| 2 | `regions` | 8 | Ready |
| 3 | `counties` | 67 | Ready |
| 4 | `fields` | 13 | Ready |
| 5 | `credentials` | 14 | Ready |
| 6 | `outlooks` | 6 | Ready |
| 7 | `strength_metrics` | 5 | Ready |
| 8 | `colleges` | 70 | Partial: facts from the real file are in, everything else is blank |
| 9 | `college_campuses` | 25 | Missing: coordinates |
| 10 | `degrees` | 423 | Partial: why is blank for all |
| 11 | `careers` | 36 | Partial: 31 occupation codes in, pay and copy blank |
| 12 | `high_schools` | 862 | Missing: coordinates |
| 13 | `college_programs` | 1,906 so far | Partial: 14 of 70 colleges |
| 14 | `career_degree` | 45 | Partial: only the 21 degrees from the prototype |
| 15 | `degree_pathways` | 0 | Missing until state college files |
| 16 | `degree_courses` | about 200 | Missing |
| 17 | `degree_stories` | varies | Missing |
| 18 | `college_strengths` | 60 | Missing |
| 19 | `college_media` | 4 or more per college | Missing |
| 20 | `college_deadlines` | 1 or more per college | Missing |
| 21 | `college_events` | varies | Deferred |
| 22 | `users` | 1 demo student | Ready |
| 23 | `saved_colleges` | 4 | Ready |
| 24 | `saved_degrees` | 7 | Partial: one saved degree gets split |
| 25 | `user_plan_tasks` | 1 | Ready |

## Lookup tables

### `sectors`

`sectors.json`. Ready. The ids match the colleges file's `sector` values. The labels come from config, where the colours stay, keyed by these ids.

### `regions`

`regions.json`. Ready. The 8 regions the map filter uses. Each is a group of whole counties.

### `counties`

`counties.json`.

| Field | Status | Notes |
| --- | --- | --- |
| `id` | Ready | FLDOE district number, 1 to 67. |
| `name` | Ready | From the high schools file, except Calhoun (no high school in the file) and Miami-Dade (FLDOE calls the district Dade). |
| `fips_code` | Ready | Census code. Check a few against the Census list. |
| `region_id` | Ready | Every county is in one of the 8 regions. |

### `fields`, `outlooks`, `strength_metrics`

`fields.json`, `outlooks.json` and `strength-metrics.json`. Ready. These are the app's own labels, sort orders and tooltips, copied from the prototype and config. Fields gained Humanities and Social Science for majors like English and psychology.

### `credentials`

`credentials.json`. Ready. BBA, BM, BArch, BAS, BGS and BDes came in with the university majors files. Other school-specific awards fold into BA or BS, and each program keeps its exact letters. One `Certificate` code covers both of Florida's kinds, the career certificate and the college credit certificate, because the same program can be either kind at different schools. `degree_pathways` shows which certificates lead into a degree. Associate and bachelor rows have `typical_months` filled. Certificate is blank, which the column allows.

## Catalog tables

### `colleges`

Colleges file.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `id` | `id` | **Missing** | A URL slug. Reuse the prototype's id for its 44 schools (`uf`, `usf`), since the demo student's saved colleges point at them. |
| `name` | `name` | Ready | |
| `short_name` | `short_name` | **Missing** | The 12 universities already have one in `abbreviation`. |
| `sector_id` | `sector` | Ready | |
| `city` | `city` | Ready | Display text. |
| `county_id` | `county_id` | Ready | Looked up from the town. A town on a county line can come out wrong, so check it. |
| `street` | `street` | Partial | 64 of 70. Missing for Florida Polytechnic, Ave Maria, Everglades, Herzing, Keiser and Indian River State. FAMU, FIU, FSU, UF and University of Miami hold only the school's name with no street number. |
| `zip` | `zip` | Partial | 64 of 70, same six. |
| `phone` | `phone` | Partial | 63 of 70. Nullable, so gaps are allowed. FAU's `561297300` is missing a digit. |
| `website_url` | `website` | Ready | |
| `lat`, `lon` | `lat`, `lon` | **Missing** | Main campus coordinates. |
| `enrollment` | `student_count` | Partial | 41 of 70 are non-zero: all 12 universities, 10 of 28 state colleges, 19 of 30 private. |
| `undergrad_enrollment` | `undergrad_count` | Partial | 41 of 70, same gaps. |
| `setting` | `setting` | **Missing** | A short label like "Big college town". |
| `tuition_in_state` | `tuition_in_state` | **Missing** | Tuition plus required fees for a full-time undergrad, whole dollars a year. Private schools use their sticker price. |
| `tuition_out_of_state` | `tuition_out_of_state` | **Missing** | Same, for non-residents. Private schools repeat the in-state figure. |
| `tuition_year` | `tuition_year` | **Missing** | e.g. `2025-26`. |
| `net_price_calculator_url` | `net_price_calculator_url` | **Missing** | IPEDS lists each school's link. |
| `admit_rate` | `admit_rate` | **Missing** | Percent, e.g. `23.0`. Null for open admission. |
| `avg_gpa` | `avg_gpa` | **Missing** | e.g. `4.4`. Null for open admission. |
| `open_admission` | `open_admission` | **Missing** | `true` or `false`. |
| `vibe` | `vibe` | **Missing** | A sentence or two on campus life. |
| `housing` | `housing` | **Missing** | A sentence on where students live. |

The file also has `religiously_affiliated`, `map_url` and a few other fields the schema doesn't use. The seeder ignores them.

### `college_campuses`

Colleges file, `colleges[].locations`. 25 branch campuses across 6 colleges.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `name` | `name` | Ready | Stored as "University of South Florida: Sarasota". The seeder keeps the part after the colon. |
| `street`, `city`, `zip`, `phone` | same | Ready | |
| `county_id` | `county_id` | Ready | Looked up from the town. |
| `lat`, `lon` | `lat`, `lon` | **Missing** | |
| `college_id`, `position` | | Derive | Parent college and order in the list. |

### `degrees`

`degrees.json`. 423 rows, one per major and credential, so Psychology BA and Psychology BS are two rows. Every row comes from the majors files, with tracks and concentrations rolled into their major and names normalized across schools. Every degree has at least one program in `college-programs.json`. New degrees get added as more college files come in.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `id`, `name` | same | Ready | |
| `credential_code` | `credential_code` | Ready | |
| `field_id` | `field_id` | Ready | Assigned by keyword for the new rows, so skim it. |
| `duration_label`, `duration_min_months`, `duration_max_months` | same | Ready | 4 years for a bachelor, 5 for BArch. |
| `why` | `why` | **Missing** | One or two sentences on why to pick the degree. |

### `careers`

`careers.json`.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `id`, `title` | same | Ready | |
| `soc_code` | `soc_code` | Partial | 31 of 36. Check each against the BLS list. Blank for Social Worker, Marine Biologist, Crime Analyst, UX / Product Designer and Agribusiness Manager, which span several codes or fit none well. `hrmgr` is titled Human Resources Specialist, so it got the specialists code (13-1071), not the managers code (11-3121). |
| `pay_low`, `pay_median`, `pay_high` | same | **Missing** | BLS Occupational Employment and Wage Statistics, Florida statewide: the 25th, 50th and 75th percentiles. |
| `pay_year` | `pay_year` | **Missing** | The survey year. |
| `outlook_id` | `outlook_id` | **Missing** | An id from `outlooks.json`. |
| `outlook_note` | `outlook_note` | **Missing** | Optional, e.g. "on Space Coast". |
| `description`, `day_description` | same | **Missing** | What the job is, and what a typical day looks like. |

### `high_schools`

High schools file.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `district_number` | `district_id` | Ready | Text in the file. The seeder converts it to a number. |
| `school_number` | `school_number` | Ready | Keep the leading zeros. |
| `name` | `name` | Ready | |
| `city` | `city` | Partial | All but Contracted Residential Services. The file uses capitals (`GAINESVILLE`), so the seeder converts them to title case. |
| `county_id` | `county_id` | Ready | Same as the district for districts 1 to 67. The 3 schools in districts 81, 85 and 86 took their town's county. |
| `lat`, `lon` | `lat`, `lon` | **Missing** | Geocode from `address`. A student's home is their school, so these drive the house marker and every miles figure. |

The seeder upserts on (`district_number`, `school_number`) and never deletes, so a school's `id` never changes.

## Link and detail tables

### From `degrees.json`

| Table | File field | Status | Notes |
| --- | --- | --- | --- |
| `career_degree` | `careers` | Partial | 45 links on the 21 degrees whose ids came from the prototype, blank for the rest. 9 careers no longer link to any degree, such as welder and pilot, because their degrees come from state colleges without files yet. |
| `degree_pathways` | `next_degrees` | **Missing** | Empty until the state college files add associate degrees that lead into these bachelor's degrees. |
| `degree_courses` | `courses` | **Missing** | Course names in display order. |
| `degree_stories` | `stories` | **Missing** | Real graduates, with their permission. The prototype's stories were invented for the design. |

### `college_programs`

`college-programs.json`. 1,906 rows from the per-college majors files, each linked to a degree in `degrees.json`. This one file decides which colleges offer which degree. `degrees.json` has no college list.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `college_id` | `college` | Derive | The college name, mapped to its id. |
| `degree_id` | `degree_id` | Ready | |
| `name`, `credential`, `department`, `url`, `description` | same | Ready | As the school publishes them. One row has no department. |
| `credits` | `credits` | Ready | Blank for UF Music Education, which lists 123 for choral and 125 for instrumental. |
| `online` | `online` | Partial | UF only. Other schools' files don't say. |

Only 14 of the 70 colleges have files so far. Each new file adds programs here and any new degrees to `degrees.json`.

### `college_strengths`

`college-strengths.json`. **Missing.** One row per state university with a blank score for each of the 5 metrics. Scores run 1 to 4. The config scores were placeholders.

### `college_media`

`college-media.json`. **Missing.** Add items to each college's `media` list. Each college needs at least one campus photo.

- **Photos.** Campus and town shots come from Wikimedia Commons, with the credit line it asks for. Dorm photos need the school's permission. The seeder uploads each file to S3.
- **Video tours.** A YouTube link from the school's official channel, in `external_url`.

### `college_deadlines`

`college-deadlines.json`. **Missing.** Add items to each college's `deadlines` list, from its admissions page, once a year. The 28 state colleges are open admission, so their dates are each term's application deadline.

### `college_events`

No file. **Deferred** until the open house emails exist, since dates change too often to collect early.

## Student tables

These come from `DatabaseSeeder`, which creates the demo student Maya Delgado.

| Table | Status | Notes |
| --- | --- | --- |
| `users` | Ready | Her high school is Riverview High School in Sarasota. Her home is the school, since the hometown override is gone. |
| `saved_colleges` | Ready | `uf`, `usf`, `valencia`, `um`. |
| `saved_degrees` | Partial | Point her saved `busadmin` at `busadmin-bs`. Drop any saved degree that no longer exists. |
| `user_plan_tasks` | Ready | One row for `visit` under `nursing-bsn`, her plan degree. |
