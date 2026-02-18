<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Company;

class CheckCompanyAccess
{
    /**
     * Vérifie que l'utilisateur a accès à la compagnie
     * 
     * Admin: accès à toutes les compagnies
     * Owner/Manager/Employee: accès uniquement à leurs compagnies
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $user = auth()->user();
        
        // Admin a accès à tout
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Récupérer l'ID de la compagnie depuis la route
        $companyId = $request->route('company') 
            ? ($request->route('company') instanceof Company 
                ? $request->route('company')->id 
                : $request->route('company'))
            : $request->input('company_id');

        if (!$companyId) {
            return response()->json([
                'success' => false,
                'message' => 'Company ID not provided',
            ], 400);
        }

        // Vérifier que l'utilisateur appartient à cette compagnie
        $companyUser = \DB::table('company_users')
            ->where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (!$companyUser) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have access to this company',
            ], 403);
        }

        // Vérifier le rôle si spécifié
        if (!empty($roles) && !in_array($companyUser->role, $roles)) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient permissions. Required role: ' . implode(' or ', $roles),
            ], 403);
        }

        // Ajouter les infos de la compagnie à la requête
        $request->merge([
            'user_company_role' => $companyUser->role,
            'user_company_permissions' => json_decode($companyUser->permissions, true) ?? [],
        ]);

        return $next($request);
    }
}
