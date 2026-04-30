<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventPhoto extends Model
{
    /** @use HasFactory<\Database\Factories\EventPhotoFactory> */
    use HasFactory;

    protected $fillable = [
        'event_id',
        'drive_file_id',
        'width',
        'height',
        'path',
        'is_analyzed',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function photoTags()
    {
        return $this->hasMany(PhotoTag::class);
    }
}
