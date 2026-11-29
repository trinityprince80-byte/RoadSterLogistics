<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DestinationCountry extends Model
{
    protected $guarded = [];
    public function ports() { return $this->hasMany(DestinationPort::class,'country_id'); }
}
