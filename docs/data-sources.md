# Data sources

This tracks where every table gets its data and what each source file is still missing. The seeders only read and reshape these files and never invent data, so a gap is fixed in the file, not in the seeder.

The schema is in [database.md](database.md). This file covers the 24 app tables and skips Laravel's own (sessions, cache, jobs).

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
| `colleges.json` | `colleges`, `college_campuses` | 70 colleges, 208 branch campuses |
| `high-schools.json` | `high_schools` | 861 schools |
| `sectors.json` | `sectors` | 3 |
| `regions.json` | `regions` | 8 |
| `counties.json` | `counties` | 67 |
| `fields.json` | `fields` | 13 |
| `credentials.json` | `credentials` | 14 |
| `outlooks.json` | `outlooks` | 6 |
| `strength-metrics.json` | `strength_metrics` | 5 |
| `degrees.json` | `degrees`, `career_degree`, `degree_pathways`, `degree_stories` | 1,144 degrees |
| `college-programs.json` | `college_programs` | 6,589 programs at 70 colleges |
| `career-picks.json` | `career_degree`, through `scripts/link-careers.py` | 139 degrees |
| `careers.json` | `careers` | 794 |
| `college-strengths.json` | `college_strengths` | 12 universities |
| `college-media.json` | `college_media` | 70 colleges |
| `college-deadlines.json` | `college_deadlines` | 154 deadlines at 47 colleges |
| `test-dates.json` | `test_dates` | 31 SAT, ACT and CLT dates, December 2026 to July 2028 |
| `demo-users.json` | `users`, `saved_colleges`, `saved_degrees`, `user_plan_tasks` | 1 demo student and 1 admin |

The college and high school files are real data from FLBOG, FLDOE and ICUF. On 2026-11-22 the team's research filled them in from IPEDS, NCES, the Census geocoder and each school's own pages, and added careers from O*NET and BLS, deadlines from admissions pages and strength scores from NSF, IPEDS, the Common Data Sets and College Scorecard. Each file's `notes` list the sources. The degree and program files come from the per-college majors files in `~/Code/colleges` (12 universities plus Miami and Rollins) and the 28 state college files in `docs/source-data/state-colleges`. State college AS and certificate degrees follow the Florida DOE 2026-27 Program and Course Inventory. The lookup files keep the app's own labels from the design prototype, which has been deleted now that the seeders read these files.

The detail files (`college-strengths.json`, `college-media.json`, `college-deadlines.json`) and `college-programs.json` name a college by its `name` in the colleges file. The seeder maps names to ids.

## Seeders

`php artisan db:seed` runs `CatalogSeeder`, then `DemoUserSeeder` outside production. `CatalogSeeder` runs these in one transaction, then clears the cached catalog:

| Seeder | Tables |
| --- | --- |
| `LookupSeeder` | `sectors`, `regions`, `counties`, `fields`, `credentials`, `outlooks`, `strength_metrics` |
| `CollegeSeeder` | `colleges`, `college_campuses` |
| `HighSchoolSeeder` | `high_schools` |
| `DegreeSeeder` | `degrees`, `careers`, `career_degree`, `degree_pathways`, `college_programs` |
| `CollegeDetailSeeder` | `college_strengths`, `college_media`, `college_deadlines` |
| `TestDateSeeder` | `test_dates` |

Reseeding is safe. Tables keyed by id are upserted, and rows gone from the file are deleted, so students' saved colleges and degrees survive. High schools are upserted on (`district_number`, `school_number`) and never deleted. Tables nothing points at, like programs, campuses, links, photos and deadlines, are cleared and reloaded. A college name or campus that doesn't resolve stops the seed with an error instead of loading a guess.

## Summary

The tables in load order, which follows the foreign keys.

| # | Table | Rows | Status |
| --- | --- | --- | --- |
| 1 | `sectors` | 3 | Ready |
| 2 | `regions` | 8 | Ready |
| 3 | `counties` | 67 | Ready |
| 4 | `fields` | 13 | Ready |
| 5 | `credentials` | 14 | Ready |
| 6 | `outlooks` | 6 | Ready |
| 7 | `strength_metrics` | 5 | Ready |
| 8 | `colleges` | 70 | Ready, with gaps in nullable fields |
| 9 | `college_campuses` | 208 | Ready |
| 10 | `degrees` | 1,144 | Ready |
| 11 | `careers` | 794 | Ready, 48 without Florida pay |
| 12 | `high_schools` | 861 | Ready |
| 13 | `college_programs` | 6,589 | Ready: all 70 colleges |
| 14 | `career_degree` | 3,728 | Ready: 34 degrees have none on purpose |
| 15 | `degree_pathways` | 259 | Partial: certificates into their AS only |
| 16 | `degree_stories` | 0 | Missing: the degree page hides the story box |
| 17 | `college_strengths` | 59 | Ready, one score blank |
| 18 | `college_media` | 154 | Partial: photos at 57 colleges, no video tours |
| 19 | `college_deadlines` | 154 | Ready: 23 colleges publish none |
| 20 | `college_events` | 0 | Deferred |
| 21 | `users` | 2: a demo student and an admin | Ready |
| 22 | `saved_colleges` | 4 | Ready |
| 23 | `saved_degrees` | 7 | Ready |
| 24 | `user_plan_tasks` | 1 | Ready |

## Lookup tables

### `sectors`

`sectors.json`. Ready. The ids match the colleges file's `sector` values. The colours stay in `config/florida.php`, keyed by these ids.

### `regions`

`regions.json`. Ready. The 8 regions the map filter uses. Each is a group of whole counties.

### `counties`

`counties.json`.

| Field | Status | Notes |
| --- | --- | --- |
| `id` | Ready | FLDOE district number, 1 to 67. |
| `name` | Ready | From the high schools file, except Calhoun (no high school in the file) and Miami-Dade (FLDOE calls the district Dade). |
| `fips_code` | Ready | Census code. All 67 checked against the 2020 Census county list. |
| `region_id` | Ready | Every county is in one of the 8 regions. |

### `fields`, `outlooks`, `strength_metrics`

`fields.json`, `outlooks.json` and `strength-metrics.json`. Ready. These are the app's own labels, sort orders and tooltips, copied from the prototype and config. Fields gained Humanities and Social Science for majors like English and psychology.

### `credentials`

`credentials.json`. Ready. BBA, BM, BArch, BAS, BGS and BDes came in with the university majors files. Other school-specific awards fold into BA or BS, and each program keeps its exact letters. One `Certificate` code covers every Florida certificate: college credit certificates, ATCs, ATDs, career certificates, apprenticeships and Certificates of Professional Preparation. The same program can be more than one kind at different schools, and each program keeps its exact award in `credential`. `degree_pathways` shows which certificates lead into a degree. Associate and bachelor rows have `typical_months` filled. Certificate is blank, which the column allows.

## Catalog tables

### `colleges`

Colleges file. Every column a row needs is filled for all 70 colleges. The gaps left are in nullable columns.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `id` | `id` | Ready | URL slug. The prototype's 44 ids are kept, so the demo student's saved colleges still resolve. |
| `name` | `name` | Ready | |
| `short_name` | `short_name` | Ready | Up to 20 characters. |
| `sector_id` | `sector` | Ready | |
| `city` | `city` | Ready | Display text. |
| `county_id` | `county_id` | Ready | Looked up from the town. A town on a county line can come out wrong, so check it. |
| `street`, `zip` | same | Ready | The five universities that had only their name as the street now have real addresses. FAU's PO box was dropped from its street. |
| `phone` | `phone` | Ready | |
| `website_url` | `website` | Ready | |
| `lat`, `lon` | `lat`, `lon` | Ready | IPEDS main campus coordinates. |
| `enrollment`, `undergrad_enrollment` | `student_count`, `undergrad_count` | Ready | 70 of 70. The state colleges and 11 private colleges use IPEDS Fall 2024 headcount, the universities the Board of Governors dashboard, and the other private colleges their own figures. |
| `setting` | `setting` | Ready | From the IPEDS locale code: Large city, Midsize city, Small city, Suburban, Small town or Rural. |
| `tuition_in_state`, `tuition_out_of_state`, `tuition_year` | same | Ready | IPEDS 2024-25. Private schools show the same figure twice. |
| `net_price_calculator_url` | same | Ready | The link IPEDS lists for each school. Several schools host theirs with a vendor, such as College Board. |
| `admit_rate` | `admit_rate` | Ready | Fall 2024. Blank exactly where `open_admission` is true. |
| `avg_gpa` | `avg_gpa` | Partial | 24 of 70, mostly from each school's Common Data Set. Blank for the 29 open-admission colleges and the 17 private schools that publish no current average. The UI shows Unknown. |
| `open_admission` | `open_admission` | Ready | |
| `rolling_admission` | `rolling_admission` | Ready | True for the 9 private schools that review applications as they arrive and publish no regular deadline. |
| `test_policy` | `test_policy` | Ready | 70 of 70. The 29 open-admission colleges are `not_required`. The 12 universities are `required` under Board of Governors Regulation 6.002. The private colleges come from IPEDS ADM2023 (ADMCON7): Florida College and Florida Tech require a score, and the other 27 let students apply without one. Check again when IPEDS publishes ADM2024. |
| `vibe`, `housing` | same | Ready | Short factual summaries. Housing capacity is from IPEDS. |

The file also has `religiously_affiliated`, `map_url` and a few other fields the schema doesn't use. The seeder ignores them.

### `college_campuses`

Colleges file, `colleges[].locations`. 208 branch campuses across 46 colleges, from each college's own locations page. Online campuses, dual-enrollment high schools, offices, military-base sites and Embry-Riddle's Worldwide sites are left out. The main campus is the `colleges` row and is the only one on the map. Branches are listed on the college page, so `lat` and `lon` are optional here. Every branch has a point. Three came from the site owner because no geocoder knew the address: SFSC Hardee, and TSC's Florida Public Safety Institute and Wakulla Environmental Institute. Four closed or moved campuses were removed: UCF Palm Bay, Ocala and South Orlando, and USF Sarasota, which moved to New College in July 2026. Saint Leo's Pasco-Hernando Education Office was removed as an office.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `name` | `name` | Ready | Written as "University of Central Florida: Cocoa" in the file. The seeder stores the part after "<college name>: ", and stops if a name doesn't start with it. |
| `street`, `city`, `zip`, `phone` | same | Ready | |
| `county_id` | `county_id` | Ready | Looked up from the town. |
| `lat`, `lon` | `lat`, `lon` | Ready | Census geocoder. |
| `college_id`, `position` | | Derive | Parent college and order in the list. |

### `degrees`

`degrees.json`. 1,144 rows, one per major and credential, so Psychology BA and Psychology BS are two rows. University rows come from the majors files, with tracks and concentrations rolled into their major and names normalized across schools. State college AS and certificate rows are the state inventory's programs, named by its titles, and the AA is one degree whose pathways are programs. Private college programs that matched no existing degree added 144 more, with a federal CIP code where one was certain. The file's notes explain how durations were set. Every degree has at least one program in `college-programs.json`.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `id`, `name` | same | Ready | |
| `credential_code` | `credential_code` | Ready | |
| | `cip_codes` | Ready | Not a column. The federal program codes that drive the career links. The seeder ignores them. |
| `field_id` | `field_id` | Ready | Assigned by keyword for the new rows, so skim it. |
| `duration_label`, `duration_min_months`, `duration_max_months` | same | Ready | 4 years for a bachelor, 5 for BArch. |
| `why` | `why` | Ready | A one- or two-sentence pitch, drafted from the program descriptions and reviewed. It names no school, since every college offering the degree shares it. |

### `careers`

`careers.json`. 794 careers: the 36 from the prototype, then one per 2018 SOC code from O*NET 31.0, less four removed as not needed (Naturopathic Physicians and three trade jobs). Military codes and "all other" catch-alls are left out. About two thirds link to no degree. They stay on purpose: many are jobs that don't need a college degree, which matters for students who won't go to college.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `id`, `title` | same | Ready | The prototype's 36 keep their short ids (`rn`). The rest are slugs of the O*NET title. |
| `soc_code` | `soc_code` | Ready | Unique. The 5 that were blank got codes: Social Worker 21-1021, Marine Biologist 19-1023, Crime Analyst 33-3021, UX / Product Designer 15-1255, Agribusiness Manager 11-9013. Crime Analyst follows O*NET, which lists it under Intelligence Analysts (33-3021.06). Its pay is the Florida figure for all detectives and criminal investigators, so it likely runs high for a civilian analyst. |
| `pay_low`, `pay_median`, `pay_high`, `pay_year`, `pay_area`, `pay_hourly` | same | Ready | BLS OEWS May 2025, 25th, 50th and 75th percentiles. Florida statewide for 746 careers (`pay_area` FL). 42 with no Florida annual wage use the national figures (`pay_area` US), fetched from the BLS public data API and labeled as US pay in the app. 4 performing jobs that BLS pays by the hour (actors, dancers, musicians and singers, DJs) are Florida hourly percentiles times 2,080 (`pay_hourly`), shown as full-time estimates. Legislators and fishing and hunting workers have no BLS wage at all and stay blank. |
| `outlook_id` | `outlook_id` | Ready | Set from FloridaCommerce 2024 to 2034 projections and O*NET Bright Outlook. The rule is in the file's notes. |
| `outlook_note` | `outlook_note` | Partial | Optional, on 73 careers. 68 of them say "National outlook (FL data unpublished)". |
| `description`, `day_description` | same | Ready | |

### `high_schools`

High schools file.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `district_number` | `district_id` | Ready | Text in the file. The seeder converts it to a number. |
| `school_number` | `school_number` | Ready | Keep the leading zeros. |
| `name` | `name` | Ready | Small words lowercase ("Academy of Science"). Broward's two Acceleration Academies are told apart by "(Progresso Drive)". |
| `city` | `city` | Ready | Normal case, one spelling per town ("Fort Lauderdale", "St. Petersburg", "Land O' Lakes"), matching the college rows. |
| `county_id` | `county_id` | Ready | Same as the district for districts 1 to 67. The 3 schools in districts 81, 85 and 86 took their town's county. |
| `lat`, `lon` | `lat`, `lon` | Ready | NCES school locations and the Census geocoder. A student's home is their school, so these drive the house marker and every miles figure. |

Contracted Residential Services in Nassau was dropped because it has no address. Seven schools listed at a charter company's office or a P.O. box now have their campus address. The three Miami-Dade Secondary Student Success Centers share 6300 NW 27th Ave and now share its point; each had carried another school's coordinates.

The seeder upserts on (`district_number`, `school_number`) and never deletes, so a school's `id` never changes.

## Link and detail tables

### From `degrees.json`

| Table | File field | Status | Notes |
| --- | --- | --- | --- |
| `career_degree` | `careers` | Ready | 3,728 links on 1,110 degrees, reaching 427 of 794 careers, sorted by title, built by `scripts/link-careers.py` from each degree's `cip_codes`, the NCES CIP to SOC crosswalk, and the hand picks in `career-picks.json`. Change links there and re-run the script. Hand picks cover the degrees the crosswalk ties to nothing. The 34 with none are on purpose: the AA, general, interdisciplinary and humanities studies, and programs whose job isn't in `careers.json`, such as polysomnography or space studies. Music therapy links to Art and Music Therapists, one row because both jobs share SOC 29-1129. Some crosswalk links are loose, such as Chief Executives on the management BAS. |
| `degree_pathways` | `next_degrees` | Partial | 259 links, each a certificate into the AS the state inventory lists as its parent. AS to bachelor's and AA to bachelor's links aren't set. |
| `degree_stories` | `stories` | **Missing** | Real graduates, with their permission. The prototype's stories were invented for the design. |

### `college_programs`

`college-programs.json`. 6,589 rows from the per-college majors files, the state college files and the private college files, each linked to a degree in `degrees.json`. This one file decides which colleges offer which degree. `degrees.json` has no college list.

| Column | File field | Status | Notes |
| --- | --- | --- | --- |
| `college_id` | `college` | Derive | The college name, mapped to its id. |
| `degree_id` | `degree_id` | Ready | |
| `name`, `credential`, `department`, `url` | same | Ready | As the school publishes them, with credential words and catalog boilerplate trimmed from state college rows. A general AA is named "Associate in Arts", or the college's own name for it. State colleges have no department. Many state college urls point at the whole catalog. The credential on 11 Eckerd and 7 Flagler rows was checked by hand, because both catalogs refuse automated requests. |
| `description` | `description` | Partial | Our own 1 or 2 sentence summary of what you study and what it prepares you for, written in one plain style from the college's text or program page. No credits, pay or marketing. AA pathways share one summary of the college's general AA. 198 are blank and show as Unknown, mostly Southeastern and Broward certificates, whose sites block automated requests. |
| `credits` | `credits` | Partial | The program total from the catalog. 697 blank: credits a page didn't confirm or gives as a range, UF Music Education, which lists 123 for choral and 125 for instrumental, and career certificates and apprenticeships, which count clock hours. Southeastern's Nursing ASN is an estimate of 70; its site blocks checks. |
| `online` | `online` | Partial | True on 87 rows: UF Online, rows whose page is the college's online version, and programs the college files mark fully online. False on 140. Blank means unknown. |

All 70 colleges have programs. Left out on purpose: combined bachelor's-plus-graduate tracks and two-degree programs (Miami's 69 and 10 at other private colleges), Florida Gateway's Biotechnology pathway, which Santa Fe awards, FAU's MBA concentrations, programs no longer on the college's site or no longer taking new students, and programs offered only outside Florida. The nine degrees that lost their last program were removed from `degrees.json`. A new college file adds programs here and any new degrees to `degrees.json`.

### `college_strengths`

`college-strengths.json`. Ready. The 12 state universities are ranked against each other on each metric: the top 3 score 4, the next 3 score 3, and so on. Sources are in the file's notes. Florida Poly's pay score is blank because College Scorecard suppresses its earnings, so it has no row for that metric and the home table shows Unknown.

### `college_media`

`college-media.json`. **Partial.** 154 photos at 57 colleges, 1 to 5 each, with the files kept out of git. Each item has its pixel `width` and `height`, and `file` is the key `media/<college id>/<kind>-<n>.jpg` on the media disk. Locally `FILESYSTEM_DISK=public`: copy `docs/source-data/media` into `storage/app/public/media` and run `php artisan storage:link` once. When hosted, `FILESYSTEM_DISK=s3`: upload the files to the bucket under `media/` and set `AWS_URL`. Reseed after changing `FILESYSTEM_DISK`, since each row stores its disk. A photo whose file isn't there yet shows the placeholder. A college with no photos shows a placeholder. The 13 without one have nothing usable on Wikimedia Commons or Openverse under any of their names, so they need a photo from the college: AdventHealth, Beacon, Broward, Chipola, Florida College, Herzing, Hillsborough, Lake-Sumter, Pensacola State, Polk, Ringling, Valencia and Warner.

- **Photos.** Campus and town shots come from Wikimedia Commons, and a few from Flickr through Openverse. Keep only CC0, public domain, CC BY and CC BY-SA files, and record the credit, licence and Commons page for each. Skip NC and ND licences. Photos from a college, including dorm photos, need its written permission, noted in `permission_note`. Put each file at the key in `file` on the media disk. The seeder stores the key and copies or uploads nothing.
- **Video tours.** A YouTube link from the school's official channel, in `external_url`.

### `college_deadlines`

`college-deadlines.json`. Ready. 154 deadlines for the 2027 entry cycle at 47 colleges, each with its admissions page. Collect them again once a year.

- **No dates.** 23 colleges have an empty list, checked again on 2026-11-22: 14 state colleges with open enrollment, 8 private schools that admit on a rolling basis, and Warner, which publishes only international dates. The rolling schools, plus Saint Leo with its one priority date, have `rolling_admission` set so the app can say so instead of showing nothing. Tallahassee State's catalog may list term dates but couldn't be opened to confirm them.
- **Kinds and labels.** `final` is the last date to apply, which colleges call "Final Deadline" or "Rolling Admission". `label` holds the college's own name when it differs from the kind, and tells rounds apart.
- **Checked.** The 9 colleges that listed two dates of one kind were checked against their admissions pages on 2026-11-22. Four scholarship deadlines listed as priority dates were removed, along with FSU's summer dates other than Early Decision and Florida Southern's unnamed Mar 1.

### `test_dates`

`test-dates.json`. Ready. Read from the College Board, ACT and CLT dates pages on 2026-11-27. The 2026-27 dates have their deadlines and score dates. The 2027-28 SAT and ACT dates are the makers' announced or projected dates, with deadlines and score dates left blank until they're published. The CLT rows are the at-home dates any student can sign up for. Schools book the in-school dates, so those are left out. Add the next school year each summer, in the file or the admin.

### `college_events`

No file. **Deferred** until the open house emails exist, since dates change too often to collect early.

## Student tables

`demo-users.json`, loaded by `DemoUserSeeder` everywhere but production. It holds Maya Delgado, the student from the design, and the site's admin, Gerad Troje. Sign in as maya.delgado@example.com with the password `password`. Every new demo account starts with `password`. A reseed doesn't reset a password that was changed in Settings. Add more demo users to the file. On a hosted server, which doesn't load this file, make the first admin with `php artisan app:admin <email>`.

| Table | Status | Notes |
| --- | --- | --- |
| `users` | Ready | The admin has no school, class or saved work. Maya's school is Riverview High School in Sarasota, found by its FLDOE district and school number (58, 0181), since another Riverview High is in Hillsborough. Her home is the school. |
| `saved_colleges` | Ready | `uf`, `usf`, `valencia`, `um`, kept in that order. |
| `saved_degrees` | Ready | Seven, with the prototype's ids mapped to current ones: `nursing-asn` to `nursing-rn-as`, `radtech` to `radiography-as`, `denthyg` to `dental-hygiene-as`, `busadmin` to `busadmin-bs`. |
| `user_plan_tasks` | Ready | One row for `visit` under `nursing-bsn`, her plan degree, with its date in the file. |
