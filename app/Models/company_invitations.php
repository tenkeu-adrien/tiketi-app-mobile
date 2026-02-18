<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CompanyInvitation extends Model
{
    protected $fillable = [
        'company_id',
        'email',
        'token',
        'role',
        'permissions',
        'expires_at',
        'accepted_at',
        'invited_by',
    ];

    protected $casts = [
        'permissions' => 'array',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($invitation) {
            $invitation->token = Str::random(64);
            $invitation->expires_at = now()->addDays(7);
        });
    }

    // Relations
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    // Méthodes
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function accept(User $user): bool
    {
        if ($this->isExpired() || $this->isAccepted()) {
            return false;
        }

        // Ajouter l'utilisateur à la compagnie
        $this->company->addUser($user, $this->role, $this->permissions ?? []);

        $this->update(['accepted_at' => now()]);

        return true;
    }
}