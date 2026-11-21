<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A Florida county. The id is its FLDOE school district number. */
class County extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function colleges(): HasMany
    {
        return $this->hasMany(College::class);
    }

    public function highSchools(): HasMany
    {
        return $this->hasMany(HighSchool::class);
    }
}
