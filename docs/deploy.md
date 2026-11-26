# Deploying

The site runs on [Laravel Cloud](https://laravel.com/cloud/docs). This covers setting up the environment, the first deploy, and the photos on S3.

## Laravel Cloud

### Environment

Create an application from this repository, then on its production environment:

- **PHP 8.2**, matching local development and the tests. Moving up is fine once the tests pass on the newer version locally.
- **Node** comes from `engines` in `package.json` (22 or newer).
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
APP_NAME="Florida Career Paths"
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
MAIL_FROM_NAME="Florida Career Paths"

MEDIA_DISK=s3                 # plus the AWS_ settings from "Photos on S3" below
```

Leave `LOG_CHANNEL` unset unless the Logs tab shows nothing after the first deploy.

The server's own disk is wiped on every deploy, which is why photos live on S3 and nothing else writes files.

### First deploy

1. Upload the photos to S3 and set the `AWS_` variables (see below).
2. Deploy. The deploy command creates the tables.
3. In the environment's **Commands** tab, open the console and run `php artisan db:seed --force`. In production it loads the catalog only, with no demo accounts.
4. Sign up on the live site with your own email, then run `php artisan app:admin you@example.com` in the console.
5. Check `/admin` loads, a college page shows its photos, and "Forgot password?" sends an email.
6. Paste a college page's link into a message to yourself and check the preview shows the title, description and the share image.
7. Add the site to [Google Search Console](https://search.google.com/search-console), then submit `https://floridacareerpaths.com/sitemap.xml` under Sitemaps.

`APP_URL` must be the real domain. The sitemap, robots.txt, canonical links and share image all build their addresses from it.

To refresh the catalog after changing `docs/source-data`, deploy and then run `php artisan db:seed --class=CatalogSeeder --force` in the console. Accounts, saved lists and plans are kept.

## Photos on S3

Photos aren't in git. The staging copy lives in `docs/source-data/media/<college id>/` on your machine (git-ignored), and the hosted site serves them from an S3 bucket at the same keys: `docs/source-data/media/uf/campus-0.jpg` is `media/uf/campus-0.jpg` in the bucket. Each `college_media` row stores that key.

### 1. Create the bucket

In the S3 console, create a bucket, e.g. `floridacareerpaths-media`, in the region you'll host in.

- **Object Ownership:** ACLs disabled (the default).
- **Block Public Access:** leave the two ACL boxes ticked. Untick the two policy boxes, "new public bucket policies" and "any public bucket policies", so the policy in step 2 can make photos readable.

### 2. Let anyone read the photos

Under Permissions → Bucket policy, paste this, with your bucket name. It opens only `media/`, and only for reading.

```json
{
  "Version": "2012-10-17",
  "Statement": [{
    "Sid": "PublicReadPhotos",
    "Effect": "Allow",
    "Principal": "*",
    "Action": "s3:GetObject",
    "Resource": "arn:aws:s3:::floridacareerpaths-media/media/*"
  }]
}
```

### 3. Give the app a key

In IAM, create a user for the app (no console access) with this policy, then create an access key for it. It can read, list and add files under `media/` and nothing else. The app never deletes photos, so it gets no delete permission.

```json
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Effect": "Allow",
      "Action": ["s3:GetObject", "s3:PutObject"],
      "Resource": "arn:aws:s3:::floridacareerpaths-media/media/*"
    },
    {
      "Effect": "Allow",
      "Action": "s3:ListBucket",
      "Resource": "arn:aws:s3:::floridacareerpaths-media",
      "Condition": { "StringLike": { "s3:prefix": "media/*" } }
    }
  ]
}
```

### 4. Upload the photos from your machine

The staging folder is only on your machine, so upload from there. Pass the bucket's settings on the command line. Laravel prefers them over `.env`, so your local site keeps using local disk.

```bash
AWS_ACCESS_KEY_ID=... AWS_SECRET_ACCESS_KEY=... \
AWS_DEFAULT_REGION=us-east-1 AWS_BUCKET=floridacareerpaths-media \
AWS_URL=https://floridacareerpaths-media.s3.us-east-1.amazonaws.com \
php artisan app:upload-media
```

It uploads each photo once, skips ones already there at the same size, and then checks that every photo row in your local database has its file in the bucket and that the first one loads from `AWS_URL`. Rerun it whenever you add photos. Add `--dry-run` to see what it would upload.

### 5. Point the server at the bucket

In the server's `.env`:

```
MEDIA_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=floridacareerpaths-media
AWS_URL=https://floridacareerpaths-media.s3.us-east-1.amazonaws.com
```

`MEDIA_DISK` must be set before the server runs `db:seed`, since the seeder writes it into each photo row. If the site was seeded first, reseed after setting it.

`AWS_URL` can later point at a CloudFront distribution in front of the bucket instead, for faster loading and a custom domain like `media.floridacareerpaths.com`. Nothing else changes.

### Photos added in the admin

On the hosted site, the admin uploads straight to the bucket, under `media/<college id>/` with a random file name. Those photos don't exist in the staging folder, and a reseed rebuilds `college_media` from `docs/source-data/college-media.json`, which drops their rows. A photo that should survive a reseed belongs in the staging folder and the JSON file too.
