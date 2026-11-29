<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $table = 'notifications_log';
    protected $guarded = [];
    protected function casts(): array { return ['sent_at'=>'datetime']; }
}
