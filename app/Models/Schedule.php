<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'route_id', 'date', 'time', 'available_seats',
    ];

    // Relations
    public function route()
    {
        return $this->belongsTo(Router::class, 'route_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}