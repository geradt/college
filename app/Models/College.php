<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A college or university. Its main campus address lives here; branches in college_campuses. */
class College extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lon' => 'float',
            'enrollment' => 'integer',
            'undergrad_enrollment' => 'integer',
            'tuition_in_state' => 'integer',
            'tuition_out_of_state' => 'integer',
            'admit_rate' => 'float',
            'avg_gpa' => 'float',
            'open_admission' => 'boolean',
            'rolling_admission' => 'boolean',
        ];
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    public function campuses(): HasMany
    {
        return $this->hasMany(CollegeCampus::class)->orderBy('position');
    }

    /**
     * Degrees offered here, once each, through college_programs. A degree
     * can have several programs here, so count with
     * degrees()->count('degrees.id') or withDegreesCount(), never a plain
     * count() or withCount('degrees'), which count programs.
     */
    public function degrees(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class, 'college_programs')->distinct();
    }

    /** Adds degrees_count: how many degrees each college offers. */
    public function scopeWithDegreesCount(Builder $query): void
    {
        $query->withCount(['programs as degrees_count' => fn ($q) => $q->select(DB::raw('count(distinct degree_id)'))]);
    }

    /** This college's own programs, several per degree when it lists tracks. */
    public function programs(): HasMany
    {
        return $this->hasMany(CollegeProgram::class)->orderBy('name');
    }

    /** Scores on the strengths table, with the 1 to 4 score on the pivot. */
    public function strengths(): BelongsToMany
    {
        return $this->belongsToMany(StrengthMetric::class, 'college_strengths', 'college_id', 'metric_id')->withPivot('score');
    }

    public function media(): HasMany
    {
        return $this->hasMany(CollegeMedia::class)->orderBy('position');
    }

    public function deadlines(): HasMany
    {
        return $this->hasMany(CollegeDeadline::class)->orderBy('due_on');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CollegeEvent::class)->orderBy('starts_at');
    }
}
