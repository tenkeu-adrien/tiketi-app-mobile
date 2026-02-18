<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matcher extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'matched_user_id', 'status', 'compatibility_score',
    ];

    // Relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function matchedUser()
    {
        return $this->belongsTo(User::class, 'matched_user_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}