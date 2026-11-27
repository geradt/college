# Deploying

The site runs on [Laravel Cloud](https://laravel.com/cloud/docs). This covers setting up the environment, the first deploy, and the photos in a Laravel Cloud bucket.

## Laravel Cloud

### Environment

Create an application from this repository, then on its production environment:

- **PHP 8.5**, matching local development and the tests. Choose it under General Settings → Runtime.
- **Node** comes from `engines` in `package.json` (22 or newer).
- **Bucket:** attach the photo bucket (see "Photos in a Laravel Cloud bucket" below).
- **Database:** attach a Laravel MySQL database. Cloud adds the `DB_` settings itself. Set its backup retention to 30 days or less, since the Privacy Policy promises deleted data leaves backups within 30 days. The Prod preset keeps 7.
- **Scheduler:** on the App cluster, turn on **Scheduler**, then save and redeploy. Without it no reminder emails go out. Cloud wakes a sleeping app for scheduled tasks, so scale to zero is fine.
- **Queue workers:** none needed. Nothing is queued; emails send as they're made.
- **Domain:** add floridacareerpaths.com under Domains. Cloud issues and renews the certificate. Turn on HSTS in the edge network settings once the site works over HTTPS.
- **Logs:** Cloud keeps application logs for 1 day on Starter, 7 on Growth and 30 on Business. The Privacy Policy says "no more than 30 days", so any plan works. Don't use a log drain that keeps them longer without changing the policy.

The app trusts Cloud's proxy headers (`trustProxies` in `bootstrap/app.php`), so it sees each student's own IP address for the login limits and builds `https` links.

### Build and deploy commands

Build commands:

```
composer install --no-dev --optimize-autoloader
npm ci --audit false
npm run build
php artisan optimize
```

Deploy commands, which run just before a new release goes live:

```
php artisan migrate --force
```

Don't seed on every deploy. A reseed replaces catalog edits made in the admin.

### Environment variables

Set these under the environment's settings. Cloud adds the database ones when the database is attached.

```
APP_NAME="FloridaCareerPaths.com"
APP_ENV=production
APP_DEBUG=false
APP_KEY=                      # php artisan key:generate --show, locally
APP_URL=https://floridacareerpaths.com

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database          # the login limits count here, so it must be shared
QUEUE_CONNECTION=sync
APP_MAINTENANCE_DRIVER=cache
APP_MAINTENANCE_STORE=database

MAIL_MAILER=...               # your email service
MAIL_FROM_ADDRESS="hello@floridacareerpaths.com"
MAIL_FROM_NAME="${APP_NAME}"

# FILESYSTEM_DISK is set by Cloud when the bucket is the default disk; no AWS_ settings needed
```

Leave `LOG_CHANNEL` unset unless the Logs tab shows nothing after the first deploy.

The server's own disk is wiped on every deploy, which is why photos live in the bucket and nothing else writes files.

### First deploy

1. Create the bucket as the default disk and upload the photos (see below).
2. Deploy. The deploy command creates the tables.
3. In the environment's **Commands** tab, open the console and run `php artisan db:seed --force`. In production it loads the catalog only, with no demo accounts.
4. Sign up on the live site with your own email, then run `php artisan app:admin you@example.com` in the console.
5. Check `/admin` loads, a college page such as `/colleges/uf` shows its photos, and "Forgot password?" sends an email. If photos are missing, check under the environment's variables that `FILESYSTEM_DISK` is the bucket's disk name.
6. Paste a college page's link into a message to yourself and check the preview shows the title, description and the share image.
7. Add the site to [Google Search Console](https://search.google.com/search-console), then submit `https://floridacareerpaths.com/sitemap.xml` under Sitemaps.

`APP_URL` must be the real domain. The sitemap, robots.txt, canonical links and share image all build their addresses from it.

To refresh the catalog after changing `docs/source-data`, deploy and then run `php artisan db:seed --class=CatalogSeeder --force` in the console. Accounts, saved lists and plans are kept.

## Photos in a Laravel Cloud bucket

Photos aren't in git. The staging copy lives in `docs/source-data/media/<college id>/` on your machine (git-ignored), and the hosted site serves them from a Laravel Cloud bucket (Cloudflare R2) at the same keys: `docs/source-data/media/uf/campus-0.jpg` is `media/uf/campus-0.jpg` in the bucket. Each `college_media` row stores that key.

### 1. Create and attach the bucket

On the environment's canvas, add a bucket.

- **Visibility: Public.** Visibility is per bucket, and students' browsers load the photos straight from it. Cloud gives a public bucket its own URL and passes it to the app.
- **Disk name:** anything, e.g. `media`.
- **Make it the default disk.** Cloud then sets `FILESYSTEM_DISK` to its name, and the app keeps photos on the default disk.

Cloud sets up that disk in the app when the bucket is attached. The app never sets per-file visibility, which R2 would reject.

### 2. Make an upload key

In the bucket's **Access keys** section, create a key with **Read and write** permission. **View credentials** shows its endpoint, access key ID and secret. Note the bucket's public URL too.

### 3. Upload the photos from your machine

The staging folder is only on your machine, so upload from there. On Cloud, Laravel builds the bucket's disk from `LARAVEL_CLOUD_DISK_CONFIG`, which doesn't exist locally, so give the command the same values from **View credentials** and the bucket's page:

```bash
php artisan app:upload-media \
  --bucket=<bucket name> \
  --endpoint=<endpoint> \
  --key=<access key ID> \
  --url=<bucket public URL>
```

It asks for the access key secret without showing it, so the secret stays out of your shell history. It sets up the disk the way Laravel does on Cloud, uploads each photo once, skips ones already there at the same size, and then checks that every photo row in your local database has its file in the bucket and that the first one loads from the public URL. Rerun it whenever you add photos. Add `--dry-run` to see what it would upload. Delete the key afterwards if you don't expect to upload again soon.

### 4. Seed after the bucket is attached

Attach the bucket before the server runs `db:seed`, since the seeder writes `FILESYSTEM_DISK` into each photo row. If the site was seeded first, reseed after attaching it.

### Photos added in the admin

On the hosted site, the admin uploads straight to the bucket, under `media/<college id>/` with a random file name. Those photos don't exist in the staging folder, and a reseed rebuilds `college_media` from `docs/source-data/college-media.json`, which drops their rows. A photo that should survive a reseed belongs in the staging folder and the JSON file too.
