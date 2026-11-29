<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['etd'=>'date','eta'=>'date','actual_arrival'=>'date']; }
    public function order() { return $this->belongsTo(Order::class); }
    public function events() { return $this->hasMany(ShipmentEvent::class)->orderBy('occurred_at'); }
}
