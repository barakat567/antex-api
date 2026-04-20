<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number', 'user_id', 'shipment_id',
        'total_amount', 'status', 'issued_date', 'due_date',
    ];

    protected $casts = [
        'issued_date' => 'date',
        'due_date' => 'date',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function shipment() { return $this->belongsTo(Shipment::class); }
}
