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

    public function url(): string
    {
        return $this->external_url ?? Storage::disk($this->disk)->url($this->path);
    }
}
