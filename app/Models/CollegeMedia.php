<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A campus photo or video tour. Uploaded files live on a filesystem disk
 * (the Laravel Cloud bucket when hosted); a video tour can instead be a YouTube link in external_url.
 */
class CollegeMedia extends Model
{
    protected $table = 'college_media';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    protected static function booted(): void
    {
        // don't leave orphaned files in the bucket
        static::deleted(function (CollegeMedia $media) {
            if ($media->disk && $media->path) {
                Storage::disk($media->disk)->delete($media->path);
            }
        });
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    /** The branch campus shown, or null for the main campus. */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(CollegeCampus::class, 'college_campus_id');
    }

    /**
     * The shape the pages need for a photo, including the credit its licence asks for.
     *
     * @return array<string, mixed>
     */
    public function toPhoto(): array
    {
        return [
            'url' => $this->url(),
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->alt_text,
            'caption' => $this->caption,
            'credit' => $this->credit,
            'license' => $this->license,
            'licenseUrl' => $this->license_url,
            'sourceUrl' => $this->source_url,
            'campus' => $this->campus?->name,
        ];
    }

    /**
     * The URL for the page, or null when the file can't be served yet, so the
     * page shows its placeholder instead of a broken image.
     *
     * - A local disk (FILESYSTEM_DISK=public) gives a site-relative path such as
     *   /storage/media/uf/campus-0.jpg, so it works on any local host and port.
     *   Null when the file hasn't been copied into storage/app/public.
     * - A bucket disk joins its public URL (Cloud provides it for a public
     *   bucket) and the key. Null when the bucket has no public URL.
     */
    public function url(): ?string
    {
        if ($this->external_url) {
            return $this->external_url;
        }
        $config = config("filesystems.disks.{$this->disk}");
        if (! $config || ! $this->path) {
            return null;
        }

        if ($config['driver'] === 'local') {
            $disk = Storage::disk($this->disk);

            return $disk->exists($this->path) ? parse_url($disk->url($this->path), PHP_URL_PATH) : null;
        }
        // A bucket is only browsable at its public URL, which Laravel Cloud
        // gives a public bucket. Without one, the storage client's own address
        // only answers signed requests, so show the placeholder instead of a
        // broken image.
        return empty($config['url']) ? null : rtrim($config['url'], '/').'/'.ltrim($this->path, '/');
    }
}
