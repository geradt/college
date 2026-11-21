<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An application deadline for one entry term. */
class CollegeDeadline extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'entry_year' => 'integer'];
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }
}
