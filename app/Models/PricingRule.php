<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingRule extends Model
{
    protected $fillable = [
        'from_city', 'to_city', 'scope',
        'weight_min', 'weight_max',
        'economy_rate', 'express_rate', 'same_day_rate', 'active',
    ];

    protected $casts = ['active' => 'boolean'];
}
