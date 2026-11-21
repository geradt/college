<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A ticked plan checklist item, recorded against the degree that was the
 * plan when it was ticked. The key is (user_id, degree_id, task), which
 * Eloquent can't address directly, so create and delete these through
 * $user->planTasks() rather than saving a loaded row.
 */
class UserPlanTask extends Model
{
    public const TASKS = ['bright', 'visit', 'courses', 'talk', 'apply'];

    /** About the student, not the degree: done once, done for every plan. */
    public const STUDENT_WIDE = ['bright', 'apply'];

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function degree(): BelongsTo
    {
        return $this->belongsTo(Degree::class);
    }
}
