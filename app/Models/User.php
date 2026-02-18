<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable  ,HasApiTokens  ;
    //  SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
  protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'destinations' ,
        'interests',
        "travel_style" ,
        'availability_status',
        'profile_visibility',
        'itinerary_visibility',
        'role',
        'company_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */ protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'interests' => 'array',
        'destinations' => 'array',
        'meta' => 'array',
    ];



    // Relations
    public function company()
    {
        return $this->belongsTo(BusCompany::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function destinations()
    {
        return $this->hasMany(UserDestination::class);
    }

    public function matches()
    {
        return $this->hasMany(Matcher::class);
    }

    public function matchedMatches()
    {
        return $this->hasMany(Matcher::class, 'matched_user_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function interests()
    {
        return $this->belongsToMany(Interest::class, 'user_interests');
    }

    public function travelStyles()
    {
        return $this->belongsToMany(TravelStyle::class, 'user_travel_styles');
    }


     public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class);
    }

    /**
     * Relation avec les compagnies (table companies)
     */
    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_users')
            ->withPivot(['role', 'permissions', 'status', 'joined_at', 'left_at'])
            ->withTimestamps();
    }

    /**
     * Vérifie si l'utilisateur est admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Vérifie si l'utilisateur a une permission
     */
    public function hasPermission(string $permission, ?Company $company = null): bool
    {
        $permissionService = app(\App\Services\PermissionService::class);
        return $permissionService->hasPermission($this, $permission, $company);
    }

    /**
     * Vérifie si l'utilisateur a un rôle dans une compagnie
     */
    public function hasRoleInCompany(Company $company, array $roles): bool
    {
        $permissionService = app(\App\Services\PermissionService::class);
        return $permissionService->hasRole($this, $roles, $company);
    }

    /**
     * Récupère le rôle de l'utilisateur dans une compagnie
     */
    public function getRoleInCompany(Company $company): ?string
    {
        if ($this->isAdmin()) {
            return 'admin';
        }

        $companyUser = $this->companies()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->first();

        return $companyUser?->pivot->role;
    }

    /**
     * Récupère toutes les permissions de l'utilisateur
     */
    public function getAllPermissions(?Company $company = null): array
    {
        $permissionService = app(\App\Services\PermissionService::class);
        return $permissionService->getUserPermissions($this, $company);
    }

    /**
     * Vérifie si l'utilisateur appartient à une compagnie
     */
    public function belongsToCompany(Company $company): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->companies()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->exists();
    }

    /**
     * Récupère les compagnies actives de l'utilisateur
     */
    public function activeCompanies()
    {
        return $this->companies()->wherePivot('status', 'active');
    }
}
