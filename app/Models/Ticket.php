<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'schedule_id',
        'company_id',
        'reference',
        'company_name',
        'from_city',
        'to_city',
        'travel_date',
        'departure_time',
        'schedule_reference',
        'quantity',
        'ticket_type',
        'base_price',
        'ticket_type_price',
        'price_per_ticket',
        'subtotal',
        'discount',
        'promo_code',
        'total_amount',
        'payment_method',
        'payment_reference',
        'payment_status',
        'qr_code_url',
        'status',
        'metadata',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'ticket_type_price' => 'decimal:2',
        'price_per_ticket' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'metadata' => 'array',
    
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }
    
    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
    // Générer une référence unique
    public static function generateReference()
    {
        do {
            $reference = 'TKT' . date('Ymd') . strtoupper(uniqid());
        } while (self::where('reference', $reference)->exists());
        
        return $reference;
    }

    // Scopes utiles
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }
}