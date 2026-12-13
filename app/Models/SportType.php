<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SportType extends Model
{
    use HasUuids;

    protected $table = 'sport_types';

    protected $fillable = ['name'];
}
