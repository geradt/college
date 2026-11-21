<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A field of study, such as Health or Trades. */
class Field extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public function degrees(): HasMany
    {
        return $this->hasMany(Degree::class);
    }
}
