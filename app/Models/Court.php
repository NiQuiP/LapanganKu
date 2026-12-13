<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    use HasUuids;

    protected $table = 'courts';

    protected $fillable = ['venue_id', 'sport_type_id', 'name', 'description', 'price_per_hour', 'is_active', 'facilities'];

    protected $casts = ['is_active' => 'boolean', 'facilities' => 'array'];

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function sport()
    {
        return $this->belongsTo(SportType::class, 'sport_type_id');
    }

    public function images()
    {
        return $this->hasMany(CourtImage::class)->orderBy('sort_order')->latest()->orderByDesc('id');
    }

    public function slots()
    {
        return $this->hasMany(TimeSlot::class);
    }
}
