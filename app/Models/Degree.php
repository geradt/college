<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    /**
     * Colleges offering this degree, once each, through college_programs.
     * A college can have several programs for one degree, so count with
     * colleges()->count('colleges.id') or withCollegesCount(), never a
     * plain count() or withCount('colleges'), which count programs.
     */
    public function colleges(): BelongsToMany
    {
        return $this->belongsToMany(College::class, 'college_programs')->distinct();
    }

    /** Adds colleges_count: how many colleges offer each degree. */
    public function scopeWithCollegesCount(Builder $query): void
    {
        $query->withCount(['programs as colleges_count' => fn ($q) => $q->select(DB::raw('count(distinct college_id)'))]);
    }

    /** Each college's version of this degree, for the degree page. */
    public function programs(): HasMany
    {
        return $this->hasMany(CollegeProgram::class)->orderBy('name');
    }

    /** Careers this degree leads to, alphabetical. */
    public function careers(): BelongsToMany
    {
        return $this->belongsToMany(Career::class)->orderBy('title');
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
