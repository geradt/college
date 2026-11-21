<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A column of the home page strengths table, such as Research & labs. */
class StrengthMetric extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
