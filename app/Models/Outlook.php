<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A hiring outlook label. Lower rank is stronger demand. */
class Outlook extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public function careers(): HasMany
    {
        return $this->hasMany(Career::class);
    }
}
