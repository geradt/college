# Data sources

This tracks where every table gets its data and what each source file is still missing. The goal is to fill every gap in the source files before the seeders run, so the seeders only read and reshape data and never invent it.

The schema is in [database.md](database.md). This file covers the 26 app tables and skips Laravel's own (sessions, cache, jobs).

## Status key

| Status | Meaning |
| --- | --- |
| **Ready** | Every row the table needs has this value in the source file. |
| **Partial** | Some rows have it. The count says how many. |
| **Missing** | No source file has it yet. Add it before loading. |
| **Derive** | The seeder can compute it from other values, so the file doesn't need it. |
| **Deferred** | Not needed for the first load. The table starts empty. |

## Source files

| File | What it holds | Rows |
| --- | --- | --- |
| `docs/florida_colleges_sus_fcs_icuf.json` | Real list of state universities, state colleges and ICUF private schools, from FLBOG, FLDOE and ICUF | 70 colleges, 25 branch campuses |
| `docs/florida_high_schools.json` | Real FLDOE list of public high schools | 862 schools in 69 districts |
| `database/data/florida.json` | The design prototype's dataset. Degree, career and descriptive campus content lives only here | 44 colleges, 32 degrees, 36 careers, 111 high schools |
| `config/florida.php` | Sector labels and colours, strength metrics and scores | 3 sectors, 5 metrics, 12 scored colleges |

Below, the files are called **colleges file**, **high schools file**, **prototype** and **config**.

## Summary

Seeders have to load the tables in this order because of foreign keys.

| # | Table | Source | Rows needed | Status |
| --- | --- | --- | --- | --- |
| 1 | `sectors` | config | 3 | Partial: ids must change to the colleges file's values |
| 2 | `regions` | prototype | 11 | Ready |
| 3 | `counties` | high schools file | 67 | Missing: FIPS codes and each county's region |
| 4 | `cities` | all three files | about 287 | Missing: county for some towns, coordinates for all |
| 5 | `fields` | prototype | 11 | Ready |
| 6 | `credentials` | prototype | about 10 | Missing: full names and levels |
| 7 | `outlooks` | prototype | 6 | Partial: ranks are missing |
| 8 | `strength_metrics` | config | 5 | Ready |
| 9 | `colleges` | colleges file + prototype | 70 | Partial: 26 colleges have only the colleges file's fields |
| 10 | `college_campuses` | colleges file | 25 | Missing: coordinates |
| 11 | `degrees` | prototype | about 40 | Partial: 8 degrees need splitting |
| 12 | `careers` | prototype | 36 | Missing: occupation codes and real pay figures |
| 13 | `high_schools` | high schools file | 862 | Missing: coordinates |
| 14 | `college_degree` | prototype | about 500 | Partial: split degrees and the 26 new colleges have no links |
| 15 | `career_degree` | prototype | about 65 | Partial: split degrees need their links |
| 16 | `degree_pathways` | none | about 8 | Missing |
| 17 | `degree_courses` | prototype | about 170 | Partial: split degrees need their own course lists |
| 18 | `degree_stories` | prototype | 21 | Partial: school and year need splitting |
| 19 | `college_strengths` | config | 60 | Ready |
| 20 | `college_media` | Wikimedia Commons, school YouTube channels | 4 or more per college | Missing |
| 21 | `college_deadlines` | admissions pages | 1 or more per college | Missing |
| 22 | `college_events` | none yet | varies | Deferred |
| 23 | `users` | `DatabaseSeeder` | 1 demo student | Ready |
| 24 | `saved_colleges` | `DatabaseSeeder` | 4 | Ready |
| 25 | `saved_degrees` | `DatabaseSeeder` | 7 | Partial: one of the demo student's saved degrees gets split |
| 26 | `user_plan_tasks` | `DatabaseSeeder` | 1 | Ready |

## Lookup tables

### `sectors`

Source: config, `sectors`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | config keys | Partial | Config keys are `University`, `State College`, `Private University`. Rename them to the colleges file's `sector` values: `state_university`, `state_college`, `private_college_university`. |
| `label` | `label` | Ready | |
| `short_label` | `short` | Ready | |
| `control` | `control` | Ready | Lowercase it: `public`, `private`. |
| `position` | | Derive | Order in config. |

Colours stay in config, keyed by the new ids.

### `regions`

Source: prototype, `colleges[].region`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | | Derive | Slug of the name, e.g. `north-central`. |
| `name` | `region` | Ready | 11 distinct names. |

### `counties`

Source: high schools file, `district_id` and `district_name`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | `district_id` | Ready | Districts 1 to 67 are the counties. Skip 81 (TSC), 85 (MDC Charters) and 86 (PHSC K12), which are college-run schools, not counties. |
| `name` | `district_name` | Ready | |
| `fips_code` | | **Missing** | 5-digit census code, e.g. `12115` for Sarasota. Add to a new `counties` list in a data file. |
| `region_id` | | **Missing** | Which of the 11 regions each county belongs to. Every county needs one, including counties with no campus. |

### `cities`

Source: town names from all three files. No file has a town list of its own.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `name` | high schools `city`, colleges file `city`, prototype `city` | Partial | About 287 distinct towns. The high schools file uses capitals (`GAINESVILLE`), so convert them to title case. One high school has no town. |
| `county_id` | high schools `district_id` | Partial | Known for any town with a high school. Towns that only have a college need their county added. |
| `lat`, `lon` | | **Missing** | Town centre coordinates. None of the files have them. |

A standalone `cities` list in a data file (name, county, lat, lon) would be simpler than piecing it together from three files.

### `fields`

Source: prototype, `fields`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | | Derive | Slug of the name. |
| `name` | `fields[]` | Ready | 11 names. |
| `position` | | Derive | Order in the list. |

### `credentials`

Source: prototype, the codes inside `degrees[].credential`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `code` | `credential` | Derive | Split combined values like `AS / BS` into separate codes: AA, AS, BA, BS, BSN, BSW, BFA, Certificate. |
| `name` | | **Missing** | e.g. "Bachelor of Science in Nursing". |
| `level` | | **Missing** | `certificate`, `associate` or `bachelor`. |
| `typical_months` | | **Missing** | Optional. Usual full-time length. |

### `outlooks`

Source: prototype, `careers[].growth`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | | Derive | Slug of the label. |
| `label` | `growth` | Ready | 6 labels once "High demand on Space Coast" splits into "High demand" plus a note. |
| `rank` | | **Missing** | Sort order: Very high demand 0, Constant openings 1, High demand 2, Growing 3, Steady 4, Competitive 5. Today that order is a regex in `Careers.vue`. |

### `strength_metrics`

Source: config, `strengths.metrics`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | `id` | Ready | |
| `label` | `label` | Ready | |
| `note` | `note` | Ready | |
| `position` | | Derive | Order in config. |

## Catalog tables

### `colleges`

Sources: the colleges file for the 70 schools and their facts, and the prototype for the descriptive fields of 44 of them. Two prototype names differ from the colleges file: "Florida A&M University" is "Florida Agricultural and Mechanical University", and "Hillsborough Community College" is now "Hillsborough College".

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | prototype `id` | Partial | 44 of 70. The 26 new colleges need a URL slug. |
| `name` | colleges file `name` | Ready | |
| `short_name` | colleges file `abbreviation`, prototype `short` | Partial | The colleges file has 12 of 70, the prototype 44. 26 need one. |
| `sector_id` | colleges file `sector` | Ready | |
| `city_id` | colleges file `city` | Derive | Look up in `cities`. |
| `street` | colleges file `street` | Partial | 64 of 70. Missing for Florida Polytechnic, Ave Maria, Everglades, Herzing, Keiser and Indian River State. Five more hold only the school's name with no street number: FAMU, FIU, FSU, UF and University of Miami. |
| `zip` | colleges file `zip` | Partial | 64 of 70, same six. |
| `phone` | colleges file `phone` | Partial | 63 of 70. Nullable, so gaps are allowed. |
| `website_url` | colleges file `website` | Ready | |
| `lat`, `lon` | prototype `lat`, `lon` | Partial | 44 of 70. |
| `enrollment` | colleges file `student_count` | Partial | 41 of 70 are non-zero: all 12 universities, 10 of 28 state colleges, 19 of 30 private. The prototype's `students` are rounded estimates, so use them only as a fallback. |
| `undergrad_enrollment` | colleges file `undergrad_count` | Partial | 41 of 70, same gaps as enrollment. |
| `setting` | prototype `setting` | Partial | 44 of 70. |
| `tuition_in_state` | prototype `cost` | Partial | 44 of 70, stored as text like "$6,380 in-state tuition". Those figures are tuition only and from the prototype, so recheck them all as tuition plus required fees, and store a number. Private schools use their sticker price. |
| `tuition_out_of_state` | | **Missing** | Non-resident tuition plus required fees. For private schools, the same as in-state. |
| `tuition_year` | | **Missing** | The academic year the two figures are for, e.g. `2025-26`. |
| `net_price_calculator_url` | | **Missing** | Every school taking federal aid publishes one. IPEDS lists each school's link. |
| `admit_rate` | prototype `admit` | Partial | 44 of 70. Stored as text like "Admit rate 23% · avg GPA 4.4". Split it into a number in the file. |
| `avg_gpa` | prototype `admit` | Partial | Same text as above. |
| `open_admission` | prototype `admit` | Partial | True where the text is "Open admission". |
| `vibe` | prototype `vibe` | Partial | 44 of 70. |
| `housing` | prototype `housing` | Partial | 44 of 70. |

All non-nullable columns need values for the 26 new colleges before loading: id, short name, coordinates, enrollment, setting, both tuition figures, admissions, vibe and housing. All 70 need the tuition year and net price calculator link. Simplest is to add them to the colleges file, so one file holds every college.

### `college_campuses`

Source: colleges file, `colleges[].locations`. 25 branch campuses across 6 colleges.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `college_id` | parent college | Derive | |
| `name` | `name` | Ready | Stored as "University of South Florida: Sarasota". Keep only the part after the colon. |
| `street` | `street` | Ready | |
| `city_id` | `city` | Derive | Look up in `cities`. |
| `zip` | `zip` | Ready | |
| `phone` | `phone` | Ready | |
| `lat`, `lon` | | **Missing** | |
| `position` | | Derive | Order in the list. |

### `degrees`

Source: prototype, `degrees`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | `id` | Partial | 24 of 32 carry over as is. The 8 combined degrees split into one row per credential with new ids: `busadmin`, `crimjust`, `fireems`, `pilot`, `avmaint`, `digmedia`, `graphdes`, `agbus`. For example `busadmin` becomes `busadmin-aa` and `busadmin-bs`. |
| `name` | `name` | Ready | |
| `credential_code` | `credential` | Partial | Ready for the 24 single-credential degrees. |
| `field_id` | `field` | Derive | Look up by name in `fields`. |
| `duration_label` | `years` | Partial | Values like "2 or 4 years" belong to the split degrees. Each new row needs its own label. |
| `duration_min_months`, `duration_max_months` | `years` | Derive | Parse the label: "8-18 months" is 8 and 18, "4 years" is 48 and 48. |
| `why` | `why` | Partial | Each split row needs its own sentence. |

### `careers`

Source: prototype, `careers`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `id` | `id` | Ready | |
| `title` | `title` | Ready | |
| `soc_code` | | **Missing** | BLS occupation code for each career, e.g. `29-1141` for Registered Nurse. Exactly one per career; narrow any title that spans several codes. |
| `pay_low` | `payLow` | **Missing** | The prototype's 36 values are placeholders. Replace with the Florida 25th percentile for the career's code. |
| `pay_median` | `flMedian` | **Missing** | Placeholder too, and stored as text like "$79,900". Replace with the Florida median (50th percentile) as a number. |
| `pay_high` | `payHigh` | **Missing** | Placeholder. Replace with the Florida 75th percentile. |
| `pay_year` | | **Missing** | The survey year the three figures come from. |
| `outlook_id` | `growth` | Derive | Look up in `outlooks`. |
| `outlook_note` | `growth` | Derive | "on Space Coast" for one career. |
| `description` | `desc` | Ready | |
| `day_description` | `day` | Ready | |

Real figures come from the BLS Occupational Employment and Wage Statistics survey, Florida statewide, which publishes the 25th, 50th and 75th percentile for every occupation code each spring.

### `high_schools`

Source: high schools file. The prototype's 111 schools get replaced; 69 of them match a real school by name and town.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `district_number` | `district_id` | Ready | Stored as text in the file; the seeder converts it to a number. |
| `school_number` | `school_number` | Ready | Keep the leading zeros. Unique together with the district across all 862 schools. |
| `name` | `name` | Ready | 862 schools. |
| `city_id` | `city` | Derive | Look up in `cities`. One school has no town. |
| `lat`, `lon` | | **Missing** | Needs geocoding from `address`. The prototype has coordinates for 111 schools, 69 of which match. |

The seeder upserts on (`district_number`, `school_number`) and never deletes, so a school's `id` stays the same and students who picked a school that later drops out of the file keep it.

## Link and detail tables

### `college_degree`

Source: prototype, `degrees[].colleges`. 484 links today.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `degree_id` | parent degree | Partial | Links on the 8 split degrees have to be divided between the new rows. A state college gives the AA or AS, and a university gives the BS. |
| `college_id` | list entry | Partial | The 26 new colleges have no links. |
| `position` | | Derive | Order in the list. |

### `career_degree`

Source: prototype, `degrees[].careers`. 57 links today.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `degree_id`, `career_id` | parent degree, list entry | Partial | Split degrees need their own career lists. |
| `position` | | Derive | |

### `degree_pathways`

Source: none.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `from_degree_id`, `to_degree_id` | | **Missing** | One row per 2+2 route, e.g. `busadmin-aa` to `busadmin-bs`. The 8 split degrees are the starting list. |
| `note` | | **Missing** | Optional. One line on how the transfer works. |

### `degree_courses`

Source: prototype, `degrees[].courses`. All 32 degrees have a list.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `degree_id` | parent degree | Partial | Split degrees each need their own list. |
| `name` | list entry | Ready | |
| `position` | | Derive | |

### `degree_stories`

Source: prototype, `degrees[].story`. 21 of 32 degrees have one.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `degree_id` | parent degree | Ready | |
| `person_name` | `name` | Ready | |
| `hometown` | `from` | Ready | |
| `college_id` | `school` | Derive | Stored as "UCF '23". Match the short name to a college. |
| `grad_year` | `school` | Derive | The year in the same string, '23 is 2023. |
| `quote` | `quote` | Ready | |
| `current_role` | `now` | Ready | |
| `position` | | Derive | 0 for each. |

These are placeholder stories from the design. Swap in real interviews before launch.

### `college_strengths`

Source: config, `strengths.scores`.

| Column | Source field | Status | Notes |
| --- | --- | --- | --- |
| `college_id` | score key | Ready | 12 public universities. |
| `metric_id` | metric order | Derive | The nth score belongs to the nth metric. |
| `score` | score value | Ready | 1 to 4. These are placeholder values for design review. |

### `college_media`

Source: Wikimedia Commons for campus and town photos, the school's permission for dorm photos, and each school's official YouTube channel for video tours. Photos go to S3. Tours are YouTube links in `external_url`, so there's nothing to host.

| Column | Status | Notes |
| --- | --- | --- |
| all | **Missing** | At least a `campus` photo per college. `dorm`, `town` and `video` fill the rest of the college page gallery. Each photo needs alt text and a credit or licence. |

### `college_deadlines`

Source: each school's admissions page, collected by hand once a year.

| Column | Status | Notes |
| --- | --- | --- |
| all | **Missing** | Application deadlines per college and entry term, with the admissions page each date came from in `source_url`. Needed for the deadline emails and the plan's last task. The 28 state colleges are open admission, so their dates are term start deadlines. |

### `college_events`

Source: none yet. Deferred until the open house emails exist, since dates change too often to collect early.

| Column | Status | Notes |
| --- | --- | --- |
| all | **Deferred** | Open houses and visit days. The table stays empty until then. |

## Student tables

These come from `DatabaseSeeder`, which creates the demo student Maya Delgado.

| Table | Status | Notes |
| --- | --- | --- |
| `users` | Ready | Her high school, Riverview High School in Sarasota, is one of the 69 prototype schools that match the real file. `plan_done` and `notify` become `user_plan_tasks` rows and the three `notify_*` columns. |
| `saved_colleges` | Ready | `uf`, `usf`, `valencia`, `um`. |
| `saved_degrees` | Partial | Her saved `busadmin` gets split. Point it at `busadmin-bs`. |
| `user_plan_tasks` | Ready | One row for `visit` under `nursing-bsn`, her plan degree. |
