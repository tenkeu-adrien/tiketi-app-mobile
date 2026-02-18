<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'legal_name',
        'registration_number',
        'tax_id',
        'description',
        'logo_path',
        'email',
        'phone',
        'phone_secondary',
        'address',
        'city',
        'country',
        'postal_code',
        'website',
        'industry',
        'founded_year',
        'currency',
        'default_ticket_price',
        'commission_rate',
        'payment_methods',
        'bank_name',
        'bank_account',
        'bank_account_holder',
        'balance',
        'status',
        'is_verified',
        'verified_at',
        'verification_data',
        'settings',
        'permissions',
        'created_by',
        'verified_by',
    ];

    protected $casts = [
        'payment_methods' => 'array',
        'verification_data' => 'array',
        'settings' => 'array',
        'permissions' => 'array',
        'default_ticket_price' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'balance' => 'decimal:2',
        'founded_year' => 'integer',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    protected $appends = ['logo_url'];

    protected static function booted(): void
    {
        static::creating(function ($company) {
            $company->slug = \Str::slug($company->name);
        });

        static::updating(function ($company) {
            if ($company->isDirty('name')) {
                $company->slug = \Str::slug($company->name);
            }
        });
    }

    // Relations
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->withPivot('role', 'permissions', 'status', 'joined_at', 'notes')
            ->withTimestamps();
    }

    public function administrators()
    {
        return $this->users()->wherePivotIn('role', ['owner', 'admin']);
    }

    public function employees()
    {
        return $this->users()->wherePivot('role', 'employee');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(CompanyInvitation::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(CompanySetting::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CompanyActivity::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function buses(): HasMany
    {
        return $this->hasMany(Bus::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // Attributs
    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value, $attributes) {
                if ($attributes['logo_path']) {
                    return \Storage::url($attributes['logo_path']);
                }
                return asset('images/default-company-logo.png');
            }
        );
    }

    // Méthodes
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function hasUser(User $user): bool
    {
        return $this->users()->where('user_id', $user->id)->exists();
    }

    public function getUserRole(User $user): ?string
    {
        $companyUser = $this->users()->where('user_id', $user->id)->first();
        return $companyUser?->pivot?->role;
    }

    public function hasPermission(User $user, string $permission): bool
    {
        if (!$this->hasUser($user)) {
            return false;
        }

        $companyUser = $this->users()->where('user_id', $user->id)->first();
        $permissions = json_decode($companyUser->pivot->permissions ?? '[]', true);
        
        // Vérifier les permissions spécifiques
        if (in_array($permission, $permissions)) {
            return true;
        }

        // Vérifier le rôle
        $role = $companyUser->pivot->role;
        $rolePermissions = $this->getRolePermissions($role);
        
        return in_array($permission, $rolePermissions);
    }

    protected function getRolePermissions(string $role): array
    {
        $permissions = [
            'owner' => ['*'],
            'admin' => [
                'manage_schedules',
                'manage_buses',
                'manage_tickets',
                'manage_payments',
                'manage_users',
                'view_reports',
                'manage_settings',
            ],
            'manager' => [
                'manage_schedules',
                'manage_buses',
                'manage_tickets',
                'view_reports',
            ],
            'employee' => [
                'view_tickets',
                'view_schedules',
            ],
        ];

        return $permissions[$role] ?? [];
    }

    public function addUser(User $user, string $role = 'employee', array $permissions = []): void
    {
        $this->users()->attach($user->id, [
            'role' => $role,
            'permissions' => json_encode($permissions),
            'status' => 'active',
            'joined_at' => now(),
        ]);

        // Log l'activité
        $this->logActivity('user_added', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'role' => $role,
        ]);
    }

    public function removeUser(User $user): void
    {
        $this->users()->updateExistingPivot($user->id, [
            'status' => 'inactive',
            'left_at' => now(),
        ]);

        // Log l'activité
        $this->logActivity('user_removed', [
            'user_id' => $user->id,
            'user_name' => $user->name,
        ]);
    }

    public function updateUserRole(User $user, string $role, array $permissions = []): void
    {
        $this->users()->updateExistingPivot($user->id, [
            'role' => $role,
            'permissions' => json_encode($permissions),
        ]);

        // Log l'activité
        $this->logActivity('user_role_updated', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'role' => $role,
        ]);
    }

    public function logActivity(string $action, array $properties = []): void
    {
        $this->activities()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $this->getActivityDescription($action, $properties),
            'properties' => $properties,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    protected function getActivityDescription(string $action, array $properties): string
    {
        $descriptions = [
            'created' => 'La compagnie a été créée',
            'updated' => 'Les informations de la compagnie ont été mises à jour',
            'status_changed' => 'Le statut de la compagnie a été changé en :status',
            'user_added' => ':user_name a été ajouté à la compagnie en tant que :role',
            'user_removed' => ':user_name a été retiré de la compagnie',
            'user_role_updated' => 'Le rôle de :user_name a été changé en :role',
            'settings_updated' => 'Les paramètres ont été mis à jour',
            'payment_methods_updated' => 'Les méthodes de paiement ont été mises à jour',
            'verified' => 'La compagnie a été vérifiée',
            'unverified' => 'La vérification de la compagnie a été retirée',
        ];

        $description = $descriptions[$action] ?? $action;
        
        foreach ($properties as $key => $value) {
            $description = str_replace(":{$key}", $value, $description);
        }

        return $description;
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('legal_name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%")
              ->orWhere('registration_number', 'like', "%{$search}%");
        });
    }

    // Méthodes statistiques
    public function getStats(): array
    {
        return [
            'total_tickets' => $this->tickets()->count(),
            'total_revenue' => $this->tickets()->sum('total_amount'),
            'total_users' => $this->users()->count(),
            'active_users' => $this->users()->wherePivot('status', 'active')->count(),
            'total_schedules' => $this->schedules()->count(),
            'active_schedules' => $this->schedules()->where('status', 'scheduled')->count(),
            'total_buses' => $this->buses()->count(),
            'average_rating' => $this->reviews()->avg('rating'),
            'total_reviews' => $this->reviews()->count(),
        ];
    }
}