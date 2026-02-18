<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Company;
use Illuminate\Auth\Access\Response;

class CompanyPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Company $company): bool
    {
        // Les admins peuvent voir toutes les compagnies
        if ($user->hasRole('admin')) {
            return true;
        }
        
        // Les utilisateurs peuvent voir les compagnies auxquelles ils appartiennent
        return $company->hasUser($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'company_creator']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Company $company): bool
    {
        // Les admins peuvent modifier toutes les compagnies
        if ($user->hasRole('admin')) {
            return true;
        }
        
        // Les owners et admins de la compagnie peuvent la modifier
        if ($company->hasUser($user)) {
            $role = $company->getUserRole($user);
            return in_array($role, ['owner', 'admin']);
        }
        
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Company $company): bool
    {
        // Seuls les admins peuvent supprimer des compagnies
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Company $company): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Company $company): bool
    {
        return $user->hasRole('super_admin');
    }

    /**
     * Determine whether the user can manage users in the company.
     */
    public function manageUsers(User $user, Company $company): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        
        if ($company->hasUser($user)) {
            $role = $company->getUserRole($user);
            return in_array($role, ['owner', 'admin']);
        }
        
        return false;
    }

    /**
     * Determine whether the user can manage schedules in the company.
     */
    public function manageSchedules(User $user, Company $company): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        
        if ($company->hasUser($user)) {
            return $company->hasPermission($user, 'manage_schedules') ||
                   in_array($company->getUserRole($user), ['owner', 'admin', 'manager']);
        }
        
        return false;
    }

    /**
     * Determine whether the user can manage payments in the company.
     */
    public function managePayments(User $user, Company $company): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        
        if ($company->hasUser($user)) {
            return $company->hasPermission($user, 'manage_payments') ||
                   in_array($company->getUserRole($user), ['owner', 'admin']);
        }
        
        return false;
    }

    /**
     * Determine whether the user can view reports in the company.
     */
    public function viewReports(User $user, Company $company): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        
        if ($company->hasUser($user)) {
            return $company->hasPermission($user, 'view_reports') ||
                   in_array($company->getUserRole($user), ['owner', 'admin', 'manager']);
        }
        
        return false;
    }

    /**
     * Determine whether the user can change company status.
     */
    public function changeStatus(User $user, Company $company): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can verify company.
     */
    public function verify(User $user, Company $company): bool
    {
        return $user->hasRole('admin');
    }
}