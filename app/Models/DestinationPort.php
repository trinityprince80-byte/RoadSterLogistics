<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DestinationPort extends Model
{
    protected $guarded = [];
    public function country() { return $this->belongsTo(DestinationCountry::class,'country_id'); }
    public function freightRates() { return $this->hasMany(FreightRate::class,'destination_port_id'); }
}
