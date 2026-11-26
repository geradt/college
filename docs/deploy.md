# Deploying

What the hosted site needs beyond the code. Sections get added as each piece is set up.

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
