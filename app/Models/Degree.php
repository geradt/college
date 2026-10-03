<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Degree extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['courses' => 'array', 'story' => 'array'];
    }

    public function colleges(): BelongsToMany
    {
        return $this->belongsToMany(College::class)->orderByPivot('position');
    }

    public function careers(): BelongsToMany
    {
        return $this->belongsToMany(Career::class)->orderByPivot('position');
    }
}
