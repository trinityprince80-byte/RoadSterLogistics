<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $guarded = [];
    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function order() { return $this->belongsTo(Order::class); }
    public function assignee() { return $this->belongsTo(User::class,'assigned_to'); }
    public function messages() { return $this->hasMany(InquiryMessage::class); }
}
