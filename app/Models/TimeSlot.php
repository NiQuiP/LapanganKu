<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TimeSlot extends Model
{
    use HasUuids;

    protected $table = 'time_slots';

    protected $fillable = ['court_id', 'start_at', 'end_at', 'price', 'status', 'held_by_booking_id', 'hold_expires_at'];

    protected $casts = ['start_at' => 'immutable_datetime', 'end_at' => 'immutable_datetime', 'hold_expires_at' => 'immutable_datetime'];

    public function court()
    {
        return $this->belongsTo(Court::class);
    }
}
