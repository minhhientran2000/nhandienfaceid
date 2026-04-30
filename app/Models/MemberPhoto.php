<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'photo_path',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    protected static function booted()
    {
        static::saved(function ($memberPhoto) {
            $memberPhoto->member->update(['is_trained' => false]);
        });

        static::deleted(function ($memberPhoto) {
            $memberPhoto->member->update(['is_trained' => false]);
        });
    }
}
