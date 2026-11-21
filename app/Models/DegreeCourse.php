<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A course listed under "Classes you would take". */
class DegreeCourse extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function degree(): BelongsTo
    {
        return $this->belongsTo(Degree::class);
    }
}
