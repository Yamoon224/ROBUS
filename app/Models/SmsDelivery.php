<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsDelivery extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_fallback' => 'boolean',
        'last_checked_at' => 'datetime',
    ];
}
