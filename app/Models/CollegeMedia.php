<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A campus photo or video tour. Uploaded files live on a filesystem disk
 * (S3); a video tour can instead be a YouTube link in external_url.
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
     * The public URL, or null when the disk isn't configured yet (no bucket
     * locally), so pages fall back to the placeholder instead of failing.
     * Set AWS_URL to the bucket or CDN address to skip the SDK entirely.
     */
    public function url(): ?string
    {
        if ($this->external_url) {
            return $this->external_url;
        }
        $config = config("filesystems.disks.{$this->disk}");
        if (! empty($config['url'])) {
            return rtrim($config['url'], '/').'/'.ltrim($this->path, '/');
        }

        return empty($config['bucket']) ? null : Storage::disk($this->disk)->url($this->path);
    }
}
