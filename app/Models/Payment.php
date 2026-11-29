<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['amount_usd'=>'decimal:2','verified_at'=>'datetime']; }
    public function order() { return $this->belongsTo(Order::class); }
    public function verifier() { return $this->belongsTo(User::class,'verified_by'); }
}
