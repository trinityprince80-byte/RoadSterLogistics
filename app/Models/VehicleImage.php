<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleImage extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['is_primary'=>'boolean']; }

    public function getUrlAttribute(): string
    {
        return asset(str_starts_with($this->path, 'images/vehicles/')
            ? $this->path
            : 'storage/'.$this->path);
    }
}
