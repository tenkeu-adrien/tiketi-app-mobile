<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RoleController extends Controller
{
    protected $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        $this->middleware('auth:sanctum');
        $this->permissionService = $permissionService;
    }

    /**
     * Récupère toutes les permissions disponibles
     */
    public function permissions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => PermissionService::PERMISSIONS,
        ]);
    }

    /**
     * Récupère les permissions par rôle
     */
    public function rolePermissions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => PermissionService::ROLE_PERMISSIONS,
        ]);
    }

    /**
     * Récupère les permissions de l'utilisateur connecté
     */
    public function myPermissions(Request $request): JsonResponse
    {
        $user = auth()->user();
        $companyId = $request->get('company_id');
        
        $company = null;
        if ($companyId) {
            $company = \App\Models\Company::find($companyId);
        }

        $permissions = $this->permissionService->getUserPermissions($user, $company);

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->id,
                'global_role' => $user->role,
                'company_id' => $companyId,
                'company_role' => $company ? $this->permissionService->getUserRoleInCompany($user, $company) : null,
                'permissions' => $permissions,
            ],
        ]);
    }

    /**
     * Récupère toutes les compagnies de l'utilisateur avec leurs rôles
     */
    public function myCompaniesWithRoles(): JsonResponse
    {
        $user = auth()->user();
        $companies = $this->permissionService->getUserCompanies($user);

        return response()->json([
            'success' => true,
            'data' => $companies,
        ]);
    }

    /**
     * Vérifie si l'utilisateur a une permission spécifique
     */
    public function checkPermission(Request $request): JsonResponse
    {
        $request->validate([
            'permission' => 'required|string',
            'company_id' => 'nullable|exists:companies,id',
        ]);

        $user = auth()->user();
        $company = $request->company_id ? \App\Models\Company::find($request->company_id) : null;

        $hasPermission = $this->permissionService->hasPermission(
            $user,
            $request->permission,
            $company
        );

        return response()->json([
            'success' => true,
            'data' => [
                'has_permission' => $hasPermission,
                'permission' => $request->permission,
                'company_id' => $request->company_id,
            ],
        ]);
    }

    /**
     * Récupère les rôles disponibles
     */
    public function roles(): JsonResponse
    {
        $roles = [
            'admin' => [
                'name' => 'Administrateur',
                'description' => 'Accès complet à toutes les fonctionnalités',
                'level' => 100,
            ],
            'owner' => [
                'name' => 'Propriétaire',
                'description' => 'Propriétaire de la compagnie avec tous les droits',
                'level' => 90,
            ],
            'manager' => [
                'name' => 'Gestionnaire',
                'description' => 'Gestion quotidienne de la compagnie',
                'level' => 70,
            ],
            'employee' => [
                'name' => 'Employé',
                'description' => 'Accès limité aux opérations courantes',
                'level' => 50,
            ],
            'user' => [
                'name' => 'Utilisateur',
                'description' => 'Utilisateur simple',
                'level' => 10,
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $roles,
        ]);
    }
}
