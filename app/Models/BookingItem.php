<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BookingItem extends Model
{
    use HasUuids;

    protected $table = 'booking_items';

    protected $fillable = ['booking_id', 'slot_id', 'price'];

    public function slot()
    {
        return $this->belongsTo(TimeSlot::class);
    }
}
