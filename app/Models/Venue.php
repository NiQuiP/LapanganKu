<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Venue extends Model
{
    use HasUuids;

    protected $table = 'venues';

    protected $fillable = ['owner_id', 'name', 'address', 'description', 'status'];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function courts()
    {
        return $this->hasMany(Court::class);
    }
}
