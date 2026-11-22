<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One college's version of a degree, e.g. UCF's Nursing (BSN) - Accelerated Second Degree BSN. */
class CollegeProgram extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits' => 'integer', 'online' => 'boolean'];
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    public function degree(): BelongsTo
    {
        return $this->belongsTo(Degree::class);
    }
}
