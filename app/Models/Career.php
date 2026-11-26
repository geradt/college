<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A job, with typical Florida pay and hiring outlook. Pay is the 25th, 50th
 * and 75th percentile from BLS wage data for Florida, matched on soc_code.
 */
class Career extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['pay_low' => 'integer', 'pay_median' => 'integer', 'pay_high' => 'integer', 'pay_year' => 'integer', 'pay_hourly' => 'boolean'];
    }

    public function outlook(): BelongsTo
    {
        return $this->belongsTo(Outlook::class);
    }

    public function degrees(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class)->orderBy('name');
    }
}
