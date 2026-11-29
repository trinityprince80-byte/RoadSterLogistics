<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['usd_to_ugx'=>'decimal:2']; }
}
