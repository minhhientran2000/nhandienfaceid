<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'date',
        'drive_folder_id',
    ];

    public function eventPhotos()
    {
        return $this->hasMany(EventPhoto::class);
    }
}
