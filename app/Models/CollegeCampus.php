<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A branch campus, such as USF St. Petersburg. */
class CollegeCampus extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lon' => 'float'];
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }
}
