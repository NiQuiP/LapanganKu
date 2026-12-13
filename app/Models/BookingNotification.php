<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BookingNotification extends Model
{
    use HasUuids;

    protected $table = 'notifications';

    protected $fillable = ['user_id', 'message', 'read_at', 'event_key'];

    protected $hidden = ['event_key'];

    protected $casts = ['read_at' => 'immutable_datetime'];
}
