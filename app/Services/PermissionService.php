<?php

namespace App\Services;

use App\Models\User;
use App\Models\Company;

class PermissionService
{
    /**
     * Permissions disponibles par module
     */
    public const PERMISSIONS = [
        // Gestion des utilisateurs
        'users.view' => 'Voir les utilisateurs',
        'users.create' => 'Créer des utilisateurs',
        'users.edit' => 'Modifier les utilisateurs',
        'users.delete' => 'Supprimer les utilisateurs',
        
        // Gestion des compagnies
        'companies.view' => 'Voir les compagnies',
        'companies.create' => 'Créer des compagnies',
        'companies.edit' => 'Modifier les compagnies',
        'companies.delete' => 'Supprimer les compagnies',
        'companies.verify' => 'Vérifier les compagnies',
        
        // Gestion des routes
        'routes.view' => 'Voir les routes',
        'routes.create' => 'Créer des routes',
        'routes.edit' => 'Modifier les routes',
        'routes.delete' => 'Supprimer les routes',
        
        // Gestion des horaires
        'schedules.view' => 'Voir les horaires',
        'schedules.create' => 'Créer des horaires',
        'schedules.edit' => 'Modifier les horaires',
        'schedules.delete' => 'Supprimer les horaires',
        
        // Gestion des tickets
        'tickets.view' => 'Voir les tickets',
        'tickets.create' => 'Créer des tickets',
        'tickets.edit' => 'Modifier les tickets',
        'tickets.delete' => 'Supprimer les tickets',
        'tickets.validate' => 'Valider les tickets',
        'tickets.refund' => 'Rembourser les tickets',
        
        // Gestion financière
        'finance.view' => 'Voir les finances',
        'finance.manage' => 'Gérer les finances',
        'finance.reports' => 'Voir les rapports financiers',
        
        // Gestion des membres de la compagnie
        'members.view' => 'Voir les membres',
        'members.invite' => 'Inviter des membres',
        'members.edit' => 'Modifier les membres',
        'members.remove' => 'Retirer des membres',
        
        // Paramètres
        'settings.view' => 'Voir les paramètres',
        'settings.edit' => 'Modifier les paramètres',
        
        // Dashboard et statistiques
        'dashboard.view' => 'Voir le dashboard',
        'stats.view' => 'Voir les statistiques',
        'reports.view' => 'Voir les rapports',
        'reports.export' => 'Exporter les rapports',
    ];

    /**
     * Permissions par défaut selon le rôle
     */
    public const ROLE_PERMISSIONS = [
        'admin' => ['*'], // Toutes les permissions
        
        'owner' => [
            'users.view', 'users.create', 'users.edit',
            'companies.view', 'companies.edit',
            'routes.view', 'routes.create', 'routes.edit', 'routes.delete',
            'schedules.view', 'schedules.create', 'schedules.edit', 'schedules.delete',
            'tickets.view', 'tickets.create', 'tickets.edit', 'tickets.validate', 'tickets.refund',
            'finance.view', 'finance.manage', 'finance.reports',
            'members.view', 'members.invite', 'members.edit', 'members.remove',
            'settings.view', 'settings.edit',
            'dashboard.view', 'stats.view', 'reports.view', 'reports.export',
        ],
        
        'manager' => [
            'users.view',
            'companies.view',
            'routes.view', 'routes.create', 'routes.edit',
            'schedules.view', 'schedules.create', 'schedules.edit',
            'tickets.view', 'tickets.create', 'tickets.edit', 'tickets.validate',
            'finance.view', 'finance.reports',
            'members.view',
            'settings.view',
            'dashboard.view', 'stats.view', 'reports.view',
        ],
        
        'employee' => [
            'routes.view',
            'schedules.view',
            'tickets.view', 'tickets.create', 'tickets.validate',
            'dashboard.view', 'stats.view',
        ],
        
        'user' => [
            'tickets.view',
        ],
    ];

    /**
     * Vérifie si un utilisateur a une permission
     */
    public function hasPermission(User $user, string $permission, ?Company $company = null): bool
    {
        // Admin a toutes les permissions
        if ($user->role === 'admin') {
            return true;
        }

        // Si c'est une permission liée à une compagnie
        if ($company) {
            $companyUser = \DB::table('company_users')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (!$companyUser) {
                return false;
            }

            // Vérifier les permissions personnalisées
            $customPermissions = json_decode($companyUser->permissions, true) ?? [];
            
            // Si l'utilisateur a toutes les permissions
            if (in_array('*', $customPermissions)) {
                return true;
            }

            // Vérifier la permission spécifique
            if (in_array($permission, $customPermissions)) {
                return true;
            }

            // Vérifier les permissions par défaut du rôle
            $rolePermissions = self::ROLE_PERMISSIONS[$companyUser->role] ?? [];
            return in_array('*', $rolePermissions) || in_array($permission, $rolePermissions);
        }

        // Permissions globales (sans compagnie)
        $rolePermissions = self::ROLE_PERMISSIONS[$user->role] ?? [];
        return in_array('*', $rolePermissions) || in_array($permission, $rolePermissions);
    }

    /**
     * Vérifie si un utilisateur a un des rôles spécifiés
     */
    public function hasRole(User $user, array $roles, ?Company $company = null): bool
    {
        // Admin a tous les rôles
        if ($user->role === 'admin') {
            return true;
        }

        // Si c'est un rôle lié à une compagnie
        if ($company) {
            $companyUser = \DB::table('company_users')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            return $companyUser && in_array($companyUser->role, $roles);
        }

        // Rôle global
        return in_array($user->role, $roles);
    }

    /**
     * Récupère toutes les permissions d'un utilisateur
     */
    public function getUserPermissions(User $user, ?Company $company = null): array
    {
        // Admin a toutes les permissions
        if ($user->role === 'admin') {
            return array_keys(self::PERMISSIONS);
        }

        // Si c'est pour une compagnie spécifique
        if ($company) {
            $companyUser = \DB::table('company_users')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (!$companyUser) {
                return [];
            }

            // Permissions personnalisées
            $customPermissions = json_decode($companyUser->permissions, true) ?? [];
            
            if (in_array('*', $customPermissions)) {
                return array_keys(self::PERMISSIONS);
            }

            // Combiner permissions du rôle et permissions personnalisées
            $rolePermissions = self::ROLE_PERMISSIONS[$companyUser->role] ?? [];
            return array_unique(array_merge($rolePermissions, $customPermissions));
        }

        // Permissions globales
        return self::ROLE_PERMISSIONS[$user->role] ?? [];
    }

    /**
     * Récupère le rôle d'un utilisateur dans une compagnie
     */
    public function getUserRoleInCompany(User $user, Company $company): ?string
    {
        if ($user->role === 'admin') {
            return 'admin';
        }

        $companyUser = \DB::table('company_users')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        return $companyUser?->role;
    }

    /**
     * Récupère toutes les compagnies d'un utilisateur avec leurs rôles
     */
    public function getUserCompanies(User $user): array
    {
        if ($user->role === 'admin') {
            return Company::all()->map(function ($company) {
                return [
                    'company' => $company,
                    'role' => 'admin',
                    'permissions' => array_keys(self::PERMISSIONS),
                ];
            })->toArray();
        }

        $companyUsers = \DB::table('company_users')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->get();

        return $companyUsers->map(function ($companyUser) {
            $company = Company::find($companyUser->company_id);
            $customPermissions = json_decode($companyUser->permissions, true) ?? [];
            $rolePermissions = self::ROLE_PERMISSIONS[$companyUser->role] ?? [];
            
            return [
                'company' => $company,
                'role' => $companyUser->role,
                'permissions' => array_unique(array_merge($rolePermissions, $customPermissions)),
            ];
        })->toArray();
    }
}
