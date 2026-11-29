<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FreightRate extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['freight_usd'=>'decimal:2','insurance_percent'=>'decimal:2','is_active'=>'boolean']; }
    public function port() { return $this->belongsTo(DestinationPort::class,'destination_port_id'); }
}
