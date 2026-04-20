<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = [
        'tracking_number', 'user_id', 'sender_address_id', 'receiver_address_id',
        'sender_name', 'sender_phone', 'sender_email',
        'receiver_name', 'receiver_phone', 'receiver_email',
        'shipment_type', 'weight', 'unit_count', 'scope',
        'status', 'cost', 'payment_method', 'notes', 'estimated_delivery',
    ];

    protected $casts = ['estimated_delivery' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function senderAddress() { return $this->belongsTo(Address::class, 'sender_address_id'); }
    public function receiverAddress() { return $this->belongsTo(Address::class, 'receiver_address_id'); }
    public function events() { return $this->hasMany(ShipmentEvent::class)->orderByDesc('occurred_at'); }
    public function invoice() { return $this->hasOne(Invoice::class); }
}
