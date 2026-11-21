<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A program of study leading to one credential, e.g. Nursing BSN. */
class Degree extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['duration_min_months' => 'integer', 'duration_max_months' => 'integer'];
    }

    public function credential(): BelongsTo
    {
        return $this->belongsTo(Credential::class, 'credential_code');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    public function colleges(): BelongsToMany
    {
        return $this->belongsToMany(College::class)->withPivot('position')->orderByPivot('position');
    }

    public function careers(): BelongsToMany
    {
        return $this->belongsToMany(Career::class)->withPivot('position')->orderByPivot('position');
    }

    /** Degrees this one leads to, e.g. an AA that transfers into a BS. */
    public function nextDegrees(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class, 'degree_pathways', 'from_degree_id', 'to_degree_id')->withPivot('note');
    }

    /** Degrees that lead into this one. */
    public function previousDegrees(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class, 'degree_pathways', 'to_degree_id', 'from_degree_id')->withPivot('note');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(DegreeCourse::class)->orderBy('position');
    }

    public function stories(): HasMany
    {
        return $this->hasMany(DegreeStory::class)->orderBy('position');
    }
}
