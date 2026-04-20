<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'name_ar', 'name_en', 'city_ar', 'city_en',
        'address_ar', 'address_en', 'phone', 'type',
        'latitude', 'longitude', 'working_hours', 'active',
    ];

    protected $casts = ['working_hours' => 'array'];
}
