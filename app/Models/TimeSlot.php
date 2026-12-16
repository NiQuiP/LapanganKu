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

    public function hasExpiredHold(): bool
    {
        return $this->status === 'HELD' && ($this->hold_expires_at?->lessThanOrEqualTo(now()) ?? false);
    }

    public function bookingItems()
    {
        return $this->hasMany(BookingItem::class, 'slot_id');
    }

    public function isRemovable(): bool
    {
        return in_array($this->status, ['AVAILABLE', 'BLOCKED'], true) && $this->start_at->isFuture();
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }
}
