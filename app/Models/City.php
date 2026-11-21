<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A Florida town. Campuses, high schools and hometowns point here. */
class City extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lon' => 'float'];
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }
}
