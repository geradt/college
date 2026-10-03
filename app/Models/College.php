<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class College extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lon' => 'float', 'students' => 'integer', 'tuition' => 'integer'];
    }

    public function degrees(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class);
    }
}
