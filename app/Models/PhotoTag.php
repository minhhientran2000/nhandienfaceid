<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhotoTag extends Model
{
    /** @use HasFactory<\Database\Factories\PhotoTagFactory> */
    use HasFactory;

    protected $fillable = [
        'event_photo_id',
        'member_id',
        'x_percent',
        'y_percent',
        'width_percent',
        'height_percent',
        'label',
        'face_crop_path',
    ];

    public function eventPhoto()
    {
        return $this->belongsTo(EventPhoto::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
