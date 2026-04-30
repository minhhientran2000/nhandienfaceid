<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    /** @use HasFactory<\Database\Factories\MemberFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'role',
        'sample_photo_path',
    ];

    public function photoTags()
    {
        return $this->hasMany(PhotoTag::class);
    }

    public function memberPhotos()
    {
        return $this->hasMany(MemberPhoto::class);
    }
}
