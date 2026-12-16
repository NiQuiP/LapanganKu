<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MabarSession extends Model
{
    use HasUuids;

    protected $fillable = ['guest_limit'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'mabar_participants');
    }
}
