<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CourtImage extends Model
{
    use HasUuids;

    protected $table = 'court_images';

    protected $fillable = ['court_id', 'image_url', 'sort_order'];
}
