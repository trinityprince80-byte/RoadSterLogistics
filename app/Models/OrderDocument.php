<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDocument extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['issue_date'=>'date','visible_to_buyer'=>'boolean']; }
}
