<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Router extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id', 'from_location', 'to_location', 'price',
    ];

    // Relations
    public function company()
    {
        return $this->belongsTo(BusCompany::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}