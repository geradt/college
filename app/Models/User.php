<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Email preference keys the front end uses, mapped to their columns. */
    public const NOTIFICATIONS = [
        'deadlines' => 'notify_deadlines',
        'openhouse' => 'notify_open_houses',
        // the monthly digest isn't built yet, so Settings hides its switch
        'digest' => 'notify_digest',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'high_school_id',
        'grad_year',
        'plan_degree_id',
        'notify_deadlines',
        'notify_open_houses',
        'notify_digest',
    ];

    /**
     * Same defaults as the migration, so a freshly created user reports
     * them before it's reloaded from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'notify_deadlines' => true,
        'notify_open_houses' => true,
        'notify_digest' => false,
        'is_admin' => false,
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
            'grad_year' => 'integer',
            'notify_deadlines' => 'boolean',
            'notify_open_houses' => 'boolean',
            'notify_digest' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    /** Full name, first then last, for anything that wants one string (mail greetings, the account menu). */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->first_name} {$this->last_name}"));
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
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

    public function planTasks(): HasMany
    {
        return $this->hasMany(UserPlanTask::class);
    }

    /**
     * The shape the front end needs for the signed-in student: profile,
     * home, saved lists and plan progress.
     *
     * @return array<string, mixed>
     */
    public function toAccount(): array
    {
        $school = $this->highSchool;
        $home = $this->home();

        return [
            'firstName' => $this->first_name,
            'lastName' => $this->last_name,
            'name' => $this->name,
            'email' => $this->email,
            'isAdmin' => $this->is_admin,
            'gradYear' => $this->grad_year,
            'school' => $school ? ['id' => $school->id, 'name' => $school->name, 'city' => $school->city] : null,
            'home' => $home,
            'savedColleges' => $this->savedColleges()->orderBy('saved_colleges.created_at')->pluck('colleges.id'),
            'savedDegrees' => $this->savedDegrees()->orderBy('saved_degrees.created_at')->pluck('degrees.id'),
            'planDegree' => $this->plan_degree_id,
            'planDone' => (object) array_fill_keys($this->planTasksDone(), true),
            'notify' => array_map(fn ($column) => (bool) $this->{$column}, self::NOTIFICATIONS),
        ];
    }

    /**
     * Tasks that count as done for the current plan: those ticked under this
     * degree, plus student-wide ones ticked under any degree.
     *
     * @return list<string>
     */
    public function planTasksDone(): array
    {
        if (! $this->plan_degree_id) {
            return [];
        }

        return $this->planTasks()
            ->where(fn ($q) => $q->where('degree_id', $this->plan_degree_id)
                ->orWhereIn('task', UserPlanTask::STUDENT_WIDE))
            ->distinct()
            ->pluck('task')
            ->all();
    }

    /**
     * Home is the student's high school, which the map marks with the house.
     * Students without a school yet get a Sarasota fallback.
     *
     * @return array{city: string, lat: float, lon: float}
     */
    public function home(): array
    {
        $school = $this->highSchool;

        return $school
            ? ['city' => $school->city, 'lat' => $school->lat, 'lon' => $school->lon]
            : ['city' => 'Sarasota', 'lat' => 27.3364, 'lon' => -82.5307];
    }
}
