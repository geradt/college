<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Florida public high school. Its location is the student's home.
 * (district_number, school_number) is FLDOE's id for it: seeders upsert on
 * that pair and never delete, so users.high_school_id stays valid.
 */
class HighSchool extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lon' => 'float', 'district_number' => 'integer'];
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }
}
