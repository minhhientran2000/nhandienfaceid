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
        'is_trained',
        'face_vector',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_trained' => 'boolean',
            'face_vector' => 'array',
        ];
    }

    public function photoTags()
    {
        return $this->hasMany(PhotoTag::class);
    }

    public function memberPhotos()
    {
        return $this->hasMany(MemberPhoto::class);
    }
}
