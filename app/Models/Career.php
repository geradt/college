<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Career extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['fl_median' => 'integer', 'pay_low' => 'integer', 'pay_high' => 'integer'];
    }

    public function degrees(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class);
    }
}
