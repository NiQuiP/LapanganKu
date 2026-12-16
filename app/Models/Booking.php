<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasUuids;

    protected $table = 'bookings';

    protected $fillable = ['user_id', 'booking_code', 'status', 'total_price', 'expires_at', 'idempotency_key'];

    protected $casts = ['expires_at' => 'immutable_datetime'];

    public function items()
    {
        return $this->hasMany(BookingItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function mabarSession()
    {
        return $this->hasOne(MabarSession::class);
    }

    public function scopeUpcomingForMabar(Builder $query): Builder
    {
        return $query->where('status', 'CONFIRMED')
            ->whereHas('items.slot')
            ->whereDoesntHave('items.slot', fn (Builder $slots) => $slots->where('start_at', '<=', now('UTC')));
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }
}
