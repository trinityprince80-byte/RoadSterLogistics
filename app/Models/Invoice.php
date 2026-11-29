<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['items'=>'array','issued_at'=>'datetime','total_usd'=>'decimal:2']; }
    public function order() { return $this->belongsTo(Order::class); }
}
