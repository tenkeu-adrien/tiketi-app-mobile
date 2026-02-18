<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusCompany extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'logo', 'description', 'contact_email', 'contact_phone',
    ];

    // Relations
    public function routes()
    {
        return $this->hasMany(Route::class); // Note: Route is aliased if needed
    }

    public function admin()
    {
        return $this->hasOne(User::class, 'company_id')->where('role', 'admin_agence');
    }
}