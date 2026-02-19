<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Hotel extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id', 'name', 'description_fr', 'description_en', 
        'city', 'country', 'main_image_url', 'category'
    ];

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
