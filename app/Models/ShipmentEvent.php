<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentEvent extends Model
{
    protected $fillable = [
        'shipment_id', 'event_type', 'location',
        'description', 'latitude', 'longitude', 'occurred_at',
    ];

    protected $casts = ['occurred_at' => 'datetime'];

    public function shipment() { return $this->belongsTo(Shipment::class); }
}
