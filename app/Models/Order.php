<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['hold_expires_at'=>'datetime','vehicle_price_usd'=>'decimal:2','freight_usd'=>'decimal:2','insurance_usd'=>'decimal:2','total_usd'=>'decimal:2']; }
    public function buyer() { return $this->belongsTo(User::class,'buyer_id'); }
    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function port() { return $this->belongsTo(DestinationPort::class,'destination_port_id'); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function shipment() { return $this->hasOne(Shipment::class); }
    public function documents() { return $this->hasMany(OrderDocument::class); }
}
