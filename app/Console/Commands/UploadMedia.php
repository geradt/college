<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Copies the campus photos from the staging folder to a disk, keeping their
 * keys: docs/source-data/media/uf/campus-0.jpg
 * becomes media/uf/campus-0.jpg. Files already there at the same size are
 * skipped, so it's safe to rerun after adding photos. Then it checks that
 * every photo row in the database has its file, and that the public URL
 * actually serves one.
 *
 * To reach the Laravel Cloud bucket from your own machine, either copy
 * LARAVEL_CLOUD_DISK_CONFIG from the Cloud environment into your local .env,
 * or pass the bucket access key's values as --bucket, --endpoint, --key and
 * --url (it asks for the secret without echoing it). Both build the disk the
 * way Laravel does on Cloud. Laravel itself only reads that variable when
 * running on Cloud, so locally nothing but this command uses it. With
 * neither, it uses --disk, which defaults to the app's default disk.
 */
class UploadMedia extends Command
{
    protected $signature = 'app:upload-media
        {--from=docs/source-data/media : Folder of <college id>/<file> photos}
        {--disk= : Disk to upload to; defaults to the default disk}
        {--bucket= : Laravel Cloud bucket name, to upload from your own machine}
        {--endpoint= : Endpoint of the bucket access key, from View credentials}
        {--key= : Access key ID of the bucket access key}
        {--secret= : The access key secret; asked for if left out}
        {--url= : Public URL of the bucket}
        {--force : Upload files that are already there too}
        {--dry-run : List what would be uploaded without uploading}';

    protected $description = 'Upload campus photos to the media disk and check every photo row has its file';

    private const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public function handle(): int
    {
        $name = match (true) {
            (bool) $this->option('bucket') => $this->cloudBucket(),
            filled(env('LARAVEL_CLOUD_DISK_CONFIG')) && ! laravel_cloud() => $this->cloudDiskConfig(),
            default => $this->option('disk') ?: config('filesystems.default'),
        };
        if ($name === null) {
            return self::FAILURE;
        }
        $config = config("filesystems.disks.{$name}");
        if (! $config) {
            $this->error("There's no disk called {$name}.");

            return self::FAILURE;
        }
        if (($config['driver'] ?? null) === 's3' && (empty($config['bucket']) || empty($config['key']))) {
            $this->error("The {$name} disk has no bucket or key. To upload to the Laravel Cloud bucket, pass --bucket, --endpoint, --key and --url.");

            return self::FAILURE;
        }
        $this->info("Uploading to the {$name} disk.");

        $from = base_path($this->option('from'));
        if (! is_dir($from)) {
            $this->error("No folder at {$from}.");

            return self::FAILURE;
        }

        $disk = Storage::disk($name);
        $files = Finder::create()->files()->in($from)->name(array_map(fn ($e) => "*.{$e}", array_keys(self::TYPES)))->sortByName();
        $uploaded = $skipped = $failed = 0;

        foreach ($files as $file) {
            $key = 'media/'.str_replace('\\', '/', $file->getRelativePathname());
            try {
                if (! $this->option('force') && $disk->exists($key) && $disk->size($key) === $file->getSize()) {
                    $skipped++;

                    continue;
                }
                if ($this->option('dry-run')) {
                    $this->line("would upload {$key}");
                    $uploaded++;

                    continue;
                }
                $ok = $disk->put($key, fopen($file->getRealPath(), 'r'), [
                    'ContentType' => self::TYPES[strtolower($file->getExtension())],
                    // a week: a replaced photo with the same key shows up within days
                    'CacheControl' => 'public, max-age=604800',
                ]);
                if (! $ok) {
                    throw new \RuntimeException('the disk refused the write');
                }
                $this->line("uploaded {$key}");
                $uploaded++;
            } catch (Throwable $e) {
                $this->error("{$key}: {$e->getMessage()}");
                $failed++;
            }
        }

        $verb = $this->option('dry-run') ? 'To upload' : 'Uploaded';
        $this->info("{$verb}: {$uploaded}. Already there: {$skipped}. Failed: {$failed}.");

        return $this->check($disk, $name) && $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** Every photo row's file is on the disk, and the first one loads from its public URL. */
    private function check($disk, string $name): bool
    {
        $paths = DB::table('college_media')->whereNotNull('path')->orderBy('id')->pluck('path');
        $missing = $paths->reject(fn ($p) => $disk->exists($p));
        foreach ($missing as $p) {
            $this->warn("No file for photo row: {$p}");
        }
        $this->info(($paths->count() - $missing->count())." of {$paths->count()} photo rows have their file.");

        $first = $paths->diff($missing)->first();
        $base = config("filesystems.disks.{$name}.url");
        if ($first && $base && ! $this->option('dry-run')) {
            $url = rtrim($base, '/').'/'.$first;
            try {
                $status = Http::timeout(10)->head($url)->status();
            } catch (Throwable $e) {
                $status = $e->getMessage();
            }
            if ($status === 200) {
                $this->info("Public URL works: {$url}");
            } else {
                $this->warn("Public URL failed ({$status}): {$url}. Check the bucket is public and --url is its public URL.");

                return false;
            }
        }

        return $missing->isEmpty();
    }

    /**
     * The bucket from LARAVEL_CLOUD_DISK_CONFIG, copied from the Cloud
     * environment: the disk named by --disk, else the default one, else the
     * only one.
     */
    private function cloudDiskConfig(): ?string
    {
        $disks = json_decode((string) env('LARAVEL_CLOUD_DISK_CONFIG'), true);
        if (! is_array($disks) || ! $disks) {
            $this->error('LARAVEL_CLOUD_DISK_CONFIG is not the JSON list Cloud sets. Copy its whole value, including the [ ].');

            return null;
        }
        $wanted = $this->option('disk');
        $disk = collect($disks)->first(fn ($d) => $wanted ? ($d['disk'] ?? null) === $wanted : ($d['is_default'] ?? false))
            ?? (count($disks) === 1 && ! $wanted ? $disks[0] : null);
        if (! $disk) {
            $this->error('LARAVEL_CLOUD_DISK_CONFIG has no '.($wanted ? "disk called {$wanted}" : 'default disk').'. Pick one with --disk.');

            return null;
        }

        return $this->registerBucket($disk['disk'], [
            'bucket' => $disk['bucket'], 'endpoint' => $disk['endpoint'], 'url' => $disk['url'],
            'key' => $disk['access_key_id'], 'secret' => $disk['access_key_secret'], 'region' => $disk['region'] ?? 'auto',
        ]);
    }

    /**
     * A disk for the Laravel Cloud bucket, set up the way Laravel does on
     * Cloud from LARAVEL_CLOUD_DISK_CONFIG (CloudBootstrapper::configureDisks).
     */
    private function cloudBucket(): ?string
    {
        foreach (['endpoint', 'key', 'url'] as $option) {
            if (! $this->option($option)) {
                $this->error("Also pass --{$option}. It's under the bucket's access key, View credentials, or on the bucket's page.");

                return null;
            }
        }

        return $this->registerBucket('cloud-bucket', [
            'bucket' => $this->option('bucket'), 'endpoint' => $this->option('endpoint'), 'url' => $this->option('url'),
            'key' => $this->option('key'), 'secret' => $this->option('secret') ?: $this->secret('Access key secret'), 'region' => 'auto',
        ]);
    }

    /** Same settings as CloudBootstrapper::configureDisks. */
    private function registerBucket(string $name, array $bucket): string
    {
        config(["filesystems.disks.{$name}" => $bucket + [
            'driver' => 's3',
            'use_path_style_endpoint' => false,
            'throw' => false,
            'report' => false,
        ]]);

        return $name;
    }
}
