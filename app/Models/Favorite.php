<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    use HasUuids;

    protected $table = 'favorites';

    protected $fillable = ['user_id', 'court_id'];

    public function court()
    {
        return $this->belongsTo(Court::class);
    }
}
