<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const NOTIFICATIONS = ['deadlines', 'openhouse', 'digest'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'high_school_id',
        'home_override',
        'grad_year',
        'plan_degree_id',
        'plan_done',
        'notify',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'plan_done' => 'array',
            'notify' => 'array',
        ];
    }

    public function highSchool(): BelongsTo
    {
        return $this->belongsTo(HighSchool::class);
    }

    public function planDegree(): BelongsTo
    {
        return $this->belongsTo(Degree::class, 'plan_degree_id');
    }

    public function savedColleges(): BelongsToMany
    {
        return $this->belongsToMany(College::class, 'saved_colleges')->withTimestamps();
    }

    public function savedDegrees(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class, 'saved_degrees')->withTimestamps();
    }

    /**
     * The shape the front end needs for the signed-in student: profile,
     * hometown, saved lists and plan progress.
     *
     * @return array<string, mixed>
     */
    public function toAccount(): array
    {
        $school = $this->highSchool;
        $home = $this->home();

        return [
            'name' => $this->name,
            'email' => $this->email,
            'gradYear' => $this->grad_year,
            'school' => $school ? ['id' => $school->id, 'name' => $school->name, 'city' => $school->city] : null,
            'homeOverride' => $this->home_override,
            'home' => $home,
            'savedColleges' => $this->savedColleges()->orderBy('saved_colleges.created_at')->pluck('colleges.id'),
            'savedDegrees' => $this->savedDegrees()->orderBy('saved_degrees.created_at')->pluck('degrees.id'),
            'planDegree' => $this->plan_degree_id,
            'planDone' => (object) ($this->plan_done ?? []),
            'notify' => array_merge(array_fill_keys(self::NOTIFICATIONS, false), $this->notify ?? []),
        ];
    }

    /**
     * Hometown comes from the high school, since a school has a fixed location.
     * The override covers students who live in a different town.
     *
     * @return array{city: string, lat: float, lon: float}
     */
    public function home(): array
    {
        if ($this->home_override) {
            $match = HighSchool::where('city', $this->home_override)->first();
            if ($match) {
                return ['city' => $this->home_override, 'lat' => (float) $match->lat, 'lon' => (float) $match->lon];
            }
        }

        $school = $this->highSchool;

        return $school
            ? ['city' => $school->city, 'lat' => (float) $school->lat, 'lon' => (float) $school->lon]
            : ['city' => 'Sarasota', 'lat' => 27.3364, 'lon' => -82.5307];
    }
}
