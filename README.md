# Florida Career Paths

Helps students explore Florida colleges and universities from three angles: where the campuses are, what you can study, and which jobs those degrees lead to. It runs on the VILT stack, which here means Vue 3, Inertia 2, Laravel 12 and Tailwind 4. The UI is a port of the "Florida Futures" Claude Design prototype.

## Setup

Requires PHP 8.2+, Composer, Node 20+ and MySQL 8.

```bash
composer install
npm install
cp .env.example .env   # skip if .env exists
php artisan key:generate
mysql -uroot -e 'CREATE DATABASE IF NOT EXISTS college; CREATE DATABASE IF NOT EXISTS college_testing'
php artisan migrate:fresh --seed
composer run dev       # server, queue, logs and Vite together
```

Then open http://localhost:8000. The seeder creates a demo student, `maya.delgado@example.com`, and an admin, both with the password `password`. The admin dashboard is at /admin.

Reminder emails go out from `php artisan app:send-reminders`, which the scheduler runs daily at 8am Eastern. Run it by hand to try it. To see emails locally without sending them, point the `MAIL_` settings at a Mailtrap inbox (see `.env.example`).

## How it fits together

- **Data.** The JSON files in `docs/source-data/` hold 70 colleges with 208 branch campuses, 6,589 programs, 1,144 degrees, 794 careers with Florida pay from the BLS, and 861 high schools. `php artisan db:seed` loads them into MySQL through `CatalogSeeder`. [Data sources](docs/data-sources.md) says where each file came from.
- **Catalog prop.** `App\Support\Catalog` builds the browse dataset and caches it. `HandleInertiaRequests` shares it with `Inertia::once()`, so the browser downloads it once and pages filter and sort without a round trip.
- **Server-side state.** Search, sign-in, saved campuses and degrees, the plan checklist and settings all live in Laravel. If a signed-out student presses Save, the pick is held in the session and added to their list once they register or log in.
- **Front end.** Pages live in `resources/js/Pages`, with one persistent layout in `Layouts/AppLayout.vue`. `composables/useFlorida.js` holds the shared logic for pay ranges, cost lines and miles from home. `Components/FloridaMap.vue` draws the map from `resources/js/data/florida.geo.json` using d3-geo and d3-zoom.
- **Design tokens.** The design system's tokens are declared in `resources/css/app.css` under Tailwind's `@theme`, so `bg-accent`, `text-neutral-700` and `rounded-md` match the design.

## Docs

- [Database schema](docs/database.md) lists every table and column with its type, length, default and constraints.
- [Data model](docs/data-model.md) traces every value the UI shows to a table and column, with the design decisions and open questions.
- [Data sources](docs/data-sources.md) tracks which file in `docs/source-data/` feeds each table and what the files still lack before loading.
- [Deploying](docs/deploy.md) covers what the hosted site needs, starting with the photos on S3.
- [Name ideas](docs/names.md) has candidate names for the app and which domains are free.

## Tests

```bash
php artisan test
```
