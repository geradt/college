<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Copies the campus photos from the staging folder to the hosted bucket (any S3-compatible
 * store, such as the Laravel Cloud bucket), keeping their keys: docs/source-data/media/uf/campus-0.jpg
 * becomes media/uf/campus-0.jpg. Files already there at the same size are
 * skipped, so it's safe to rerun after adding photos. Then it checks that
 * every photo row in the database has its file, and that the public URL
 * actually serves one.
 */
class UploadMedia extends Command
{
    protected $signature = 'app:upload-media
        {--from=docs/source-data/media : Folder of <college id>/<file> photos}
        {--disk=s3 : Filesystem disk to upload to}
        {--force : Upload files that are already there too}
        {--dry-run : List what would be uploaded without uploading}';

    protected $description = 'Upload campus photos to the media disk and check every photo row has its file';

    private const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public function handle(): int
    {
        $name = $this->option('disk');
        $config = config("filesystems.disks.{$name}");
        if (! $config) {
            $this->error("There's no disk called {$name}.");

            return self::FAILURE;
        }
        if (($config['driver'] ?? null) === 's3' && (empty($config['bucket']) || empty($config['key']))) {
            $this->error('Set AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION and AWS_BUCKET first.');

            return self::FAILURE;
        }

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

        return $this->check($disk) && $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** Every photo row's file is on the disk, and the first one loads from its public URL. */
    private function check($disk): bool
    {
        $paths = DB::table('college_media')->whereNotNull('path')->orderBy('id')->pluck('path');
        $missing = $paths->reject(fn ($p) => $disk->exists($p));
        foreach ($missing as $p) {
            $this->warn("No file for photo row: {$p}");
        }
        $this->info(($paths->count() - $missing->count())." of {$paths->count()} photo rows have their file.");

        $first = $paths->diff($missing)->first();
        $base = config('filesystems.disks.'.$this->option('disk').'.url');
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
                $this->warn("Public URL failed ({$status}): {$url}. Check the bucket is public and AWS_URL is its public URL.");

                return false;
            }
        }

        return $missing->isEmpty();
    }
}
