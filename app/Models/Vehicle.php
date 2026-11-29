<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;
    protected $guarded = [];
    protected function casts(): array { return ['price_usd'=>'decimal:2','is_featured'=>'boolean','year'=>'integer','mileage_km'=>'integer','engine_cc'=>'integer']; }
    public function images() { return $this->hasMany(VehicleImage::class)->orderBy('sort_order'); }
    public function primaryImage() { return $this->hasOne(VehicleImage::class)->where('is_primary',true); }
    public function orders() { return $this->hasMany(Order::class); }
}
