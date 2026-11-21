<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An award such as AA, BS or Certificate. Each degree gives exactly one. */
class Credential extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    protected $guarded = [];

    public function degrees(): HasMany
    {
        return $this->hasMany(Degree::class, 'credential_code');
    }
}
