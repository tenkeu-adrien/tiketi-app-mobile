<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Models\CompanyInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        // TODO: Créer le middleware role
        // $this->middleware('role:admin')->except(['index', 'show', 'myCompanies']);
        // $this->authorizeResource(Company::class, 'company');
    }

    /**
     * Display a listing of companies.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Company::query();
        
        // Filtrage
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('search')) {
            $query->search($request->search);
        }
        
        if ($request->has('verified')) {
            $query->where('is_verified', $request->boolean('verified'));
        }
        
        // Tri
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);
        
        // Pagination
        $perPage = $request->get('per_page', 15);
        $companies = $query->paginate($perPage);
        
        // Inclure les statistiques si demandé
        if ($request->boolean('include_stats')) {
            $companies->getCollection()->transform(function ($company) {
                $company->stats = $company->getStats();
                return $company;
            });
        }
        
        return response()->json([
            'success' => true,
            'data' => $companies->items(),
            'meta' => [
                'total' => $companies->total(),
                'per_page' => $companies->perPage(),
                'current_page' => $companies->currentPage(),
                'last_page' => $companies->lastPage(),
            ],
        ]);
    }

    /**
     * Store a newly created company.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'registration_number' => 'nullable|string|max:100|unique:companies',
            'tax_id' => 'nullable|string|max:100|unique:companies',
            'description' => 'nullable|string|max:1000',
            'logo' => 'nullable|image|max:5120', // 5MB max
            'email' => 'required|email|unique:companies',
            'phone' => 'required|string|unique:companies',
            'phone_secondary' => 'nullable|string',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'industry' => 'nullable|string|max:100',
            'founded_year' => 'nullable|integer|min:1800|max:' . date('Y'),
            
            // Configuration financière
            'currency' => 'nullable|string|max:3',
            'default_ticket_price' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'payment_methods' => 'nullable|array',
            'payment_methods.*' => 'string|in:mobile,card,cash,qr,bank',
            'bank_name' => 'nullable|string|max:100',
            'bank_account' => 'nullable|string|max:100',
            'bank_account_holder' => 'nullable|string|max:255',
            
            // Gestion des accès
            'admin_users' => 'nullable|array',
            'admin_users.*' => 'exists:users,id',
            'permissions' => 'nullable|array',
            
            // Configuration
            'status' => 'nullable|in:active,inactive,suspended,pending',
            'verification_required' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // Créer la compagnie
            $company = new Company();
            $company->fill($request->only([
                'name', 'legal_name', 'registration_number', 'tax_id', 'description',
                'email', 'phone', 'phone_secondary', 'address', 'city', 'country',
                'postal_code', 'website', 'industry', 'founded_year', 'currency',
                'default_ticket_price', 'commission_rate', 'status',
            ]));
            
            $company->payment_methods = $request->payment_methods;
            $company->permissions = $request->permissions;
            $company->created_by = auth()->id();
            $company->is_verified = !$request->boolean('verification_required');
            
            // Upload du logo
            if ($request->hasFile('logo')) {
                $path = $request->file('logo')->store('company-logos', 'public');
                $company->logo_path = $path;
            }
            
            $company->save();
            
            // Ajouter l'utilisateur créateur comme owner
            $company->addUser(auth()->user(), 'owner', ['*']);
            
            // Ajouter les administrateurs spécifiés
            if ($request->has('admin_users')) {
                foreach ($request->admin_users as $userId) {
                    $user = User::find($userId);
                    if ($user && $user->id !== auth()->id()) {
                        $company->addUser($user, 'admin', $request->permissions ?? []);
                    }
                }
            }
            
            // Log l'activité
            $company->logActivity('created');
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Company created successfully',
                'data' => $company->load(['creator', 'administrators']),
            ], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Company creation error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create company',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display the specified company.
     */
    public function show(Company $company): JsonResponse
    {
        $company->load([
            'creator',
            'verifier',
            'administrators',
            'settings',
        ]);
        
        // Inclure les statistiques
        $company->stats = $company->getStats();
        
        return response()->json([
            'success' => true,
            'data' => $company,
        ]);
    }

    /**
     * Update the specified company.
     */
    public function update(Request $request, Company $company): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'registration_number' => 'nullable|string|max:100|unique:companies,registration_number,' . $company->id,
            'tax_id' => 'nullable|string|max:100|unique:companies,tax_id,' . $company->id,
            'description' => 'nullable|string|max:1000',
            'logo' => 'nullable|image|max:5120',
            'email' => 'sometimes|email|unique:companies,email,' . $company->id,
            'phone' => 'sometimes|string|unique:companies,phone,' . $company->id,
            'phone_secondary' => 'nullable|string',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'currency' => 'nullable|string|max:3',
            'default_ticket_price' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'payment_methods' => 'nullable|array',
            'payment_methods.*' => 'string|in:mobile,card,cash,qr,bank',
            'bank_name' => 'nullable|string|max:100',
            'bank_account' => 'nullable|string|max:100',
            'bank_account_holder' => 'nullable|string|max:255',
            'status' => 'sometimes|in:active,inactive,suspended,pending',
            'is_verified' => 'nullable|boolean',
            'permissions' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // Sauvegarder l'ancien statut pour le log
            $oldStatus = $company->status;
            
            // Mettre à jour les champs
            $company->fill($request->only([
                'name', 'legal_name', 'registration_number', 'tax_id', 'description',
                'email', 'phone', 'phone_secondary', 'address', 'city', 'country',
                'postal_code', 'website', 'currency', 'default_ticket_price',
                'commission_rate', 'status', 'is_verified',
            ]));
            
            // Mettre à jour les méthodes de paiement
            if ($request->has('payment_methods')) {
                $company->payment_methods = $request->payment_methods;
            }
            
            // Mettre à jour les permissions
            if ($request->has('permissions')) {
                $company->permissions = $request->permissions;
            }
            
            // Mettre à jour les infos bancaires
            if ($request->has('bank_name')) {
                $company->bank_name = $request->bank_name;
            }
            if ($request->has('bank_account')) {
                $company->bank_account = $request->bank_account;
            }
            if ($request->has('bank_account_holder')) {
                $company->bank_account_holder = $request->bank_account_holder;
            }
            
            // Upload du nouveau logo
            if ($request->hasFile('logo')) {
                // Supprimer l'ancien logo s'il existe
                if ($company->logo_path) {
                    Storage::disk('public')->delete($company->logo_path);
                }
                
                $path = $request->file('logo')->store('company-logos', 'public');
                $company->logo_path = $path;
            }
            
            // Marquer comme vérifié si demandé
            if ($request->boolean('is_verified') && !$company->is_verified) {
                $company->verified_at = now();
                $company->verified_by = auth()->id();
            }
            
            $company->save();
            
            // Log l'activité
            $company->logActivity('updated');
            
            // Log le changement de statut si modifié
            if ($oldStatus !== $company->status) {
                $company->logActivity('status_changed', [
                    'old_status' => $oldStatus,
                    'new_status' => $company->status,
                ]);
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Company updated successfully',
                'data' => $company->fresh(['creator', 'verifier']),
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Company update error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update company',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Remove the specified company.
     */
    public function destroy(Company $company): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Soft delete la compagnie
            $company->delete();
            
            // Désactiver tous les utilisateurs associés
            $company->users()->update(['company_users.status' => 'inactive']);
            
            // Log l'activité
            $company->logActivity('deleted');
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Company deleted successfully',
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Company deletion error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete company',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get companies for current authenticated user.
     */
    public function myCompanies(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        $query = $user->companies();
        
        // Filtrage
        if ($request->has('status')) {
            $query->where('companies.status', $request->status);
        }
        
        // Pagination
        $perPage = $request->get('per_page', 10);
        $companies = $query->paginate($perPage);
        
        // Inclure le rôle de l'utilisateur dans chaque compagnie
        $companies->getCollection()->transform(function ($company) use ($user) {
            $company->user_role = $company->getUserRole($user);
            $company->user_permissions = $company->users()
                ->where('user_id', $user->id)
                ->first()
                ?->pivot
                ?->permissions;
            return $company;
        });
        
        return response()->json([
            'success' => true,
            'data' => $companies->items(),
            'meta' => [
                'total' => $companies->total(),
                'per_page' => $companies->perPage(),
                'current_page' => $companies->currentPage(),
            ],
        ]);
    }

    /**
     * Get company statistics.
     */
    public function stats(Company $company): JsonResponse
    {
        $stats = $company->getStats();
        
        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get recent tickets for company.
     */
    public function recentTickets(Company $company, Request $request): JsonResponse
    {
        $limit = $request->get('limit', 20);
        
        $tickets = $company->tickets()
            ->with(['user', 'schedule'])
            ->latest()
            ->limit($limit)
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $tickets,
        ]);
    }

    /**
     * Get company users.
     */
    public function users(Company $company, Request $request): JsonResponse
    {
        $query = $company->users();
        
        // Filtrage par rôle
        if ($request->has('role')) {
            $query->wherePivot('role', $request->role);
        }
        
        // Filtrage par statut
        if ($request->has('status')) {
            $query->wherePivot('status', $request->status);
        }
        
        $users = $query->paginate($request->get('per_page', 20));
        
        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    /**
     * Add user to company.
     */
    public function addUser(Company $company, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:owner,admin,manager,employee',
            'permissions' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Vérifier les permissions
        if (!auth()->user()->can('manage_users', $company)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to add users to this company',
            ], 403);
        }

        $user = User::find($request->user_id);
        
        // Vérifier si l'utilisateur est déjà dans la compagnie
        if ($company->hasUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'User already exists in this company',
            ], 400);
        }

        $company->addUser($user, $request->role, $request->permissions ?? []);

        return response()->json([
            'success' => true,
            'message' => 'User added to company successfully',
            'data' => $user->load(['roles']),
        ]);
    }

    /**
     * Remove user from company.
     */
    public function removeUser(Company $company, User $user): JsonResponse
    {
        // Vérifier les permissions
        if (!auth()->user()->can('manage_users', $company)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to remove users from this company',
            ], 403);
        }

        // Ne pas permettre de se retirer soi-même si c'est le seul owner
        if ($user->id === auth()->id() && $company->getUserRole($user) === 'owner') {
            $ownerCount = $company->users()
                ->wherePivot('role', 'owner')
                ->wherePivot('status', 'active')
                ->count();
            
            if ($ownerCount <= 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot remove the only owner from the company',
                ], 400);
            }
        }

        $company->removeUser($user);

        return response()->json([
            'success' => true,
            'message' => 'User removed from company successfully',
        ]);
    }

    /**
     * Update user role in company.
     */
    public function updateUserRole(Company $company, User $user, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|in:owner,admin,manager,employee',
            'permissions' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Vérifier les permissions
        if (!auth()->user()->can('manage_users', $company)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update user roles in this company',
            ], 403);
        }

        // Vérifier que l'utilisateur est dans la compagnie
        if (!$company->hasUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'User is not a member of this company',
            ], 404);
        }

        $company->updateUserRole($user, $request->role, $request->permissions ?? []);

        return response()->json([
            'success' => true,
            'message' => 'User role updated successfully',
        ]);
    }

    /**
     * Invite user to company.
     */
    public function inviteUser(Company $company, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'role' => 'required|in:owner,admin,manager,employee',
            'permissions' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Vérifier les permissions
        if (!auth()->user()->can('manage_users', $company)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to invite users to this company',
            ], 403);
        }

        // Vérifier si l'utilisateur existe déjà
        $existingUser = User::where('email', $request->email)->first();
        if ($existingUser && $company->hasUser($existingUser)) {
            return response()->json([
                'success' => false,
                'message' => 'User already exists in this company',
            ], 400);
        }

        // Vérifier si une invitation est déjà en cours
        $existingInvitation = CompanyInvitation::where('company_id', $company->id)
            ->where('email', $request->email)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
        
        if ($existingInvitation) {
            return response()->json([
                'success' => false,
                'message' => 'An active invitation already exists for this email',
            ], 400);
        }

        // Créer l'invitation
        $invitation = new CompanyInvitation();
        $invitation->company_id = $company->id;
        $invitation->email = $request->email;
        $invitation->role = $request->role;
        $invitation->permissions = $request->permissions;
        $invitation->invited_by = auth()->id();
        $invitation->save();

        // Envoyer l'email d'invitation (à implémenter)
        // Mail::to($request->email)->send(new CompanyInvitationMail($invitation));

        return response()->json([
            'success' => true,
            'message' => 'Invitation sent successfully',
            'data' => $invitation,
        ]);
    }

    /**
     * Get company activities.
     */
    public function activities(Company $company, Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        
        $activities = $company->activities()
            ->with('user')
            ->latest()
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $activities,
        ]);
    }

    /**
     * Export companies data.
     */
    public function export(Request $request)
    {
        $query = Company::query();
        
        // Appliquer les filtres
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('verified')) {
            $query->where('is_verified', $request->boolean('verified'));
        }
        
        $companies = $query->with(['creator', 'verifier'])->get();
        
        // Préparer les données pour l'export
        $data = $companies->map(function ($company) {
            return [
                'ID' => $company->id,
                'Nom' => $company->name,
                'Raison sociale' => $company->legal_name,
                'Email' => $company->email,
                'Téléphone' => $company->phone,
                'Adresse' => $company->address,
                'Ville' => $company->city,
                'Pays' => $company->country,
                'Site web' => $company->website,
                'Statut' => $company->status,
                'Vérifié' => $company->is_verified ? 'Oui' : 'Non',
                'Date création' => $company->created_at->format('d/m/Y H:i'),
                'Créé par' => $company->creator->name ?? 'N/A',
                'Solde' => $company->balance,
                'Prix par défaut' => $company->default_ticket_price,
                'Commission' => $company->commission_rate . '%',
            ];
        });
        
        // Générer le fichier Excel
        return \Excel::download(
            new \App\Exports\CompaniesExport($data),
            'companies_' . date('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Verify a company (Admin only)
     */
    public function verify(Company $company): JsonResponse
    {
        if (!auth()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only admins can verify companies',
            ], 403);
        }

        if ($company->is_verified) {
            return response()->json([
                'success' => false,
                'message' => 'Company is already verified',
            ], 400);
        }

        try {
            DB::beginTransaction();

            $company->is_verified = true;
            $company->verified_at = now();
            $company->verified_by = auth()->id();
            $company->status = 'active';
            $company->save();

            // Log l'activité
            $company->logActivity('verified', [
                'verified_by' => auth()->user()->name,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Company verified successfully',
                'data' => $company->fresh(['verifier']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Company verification error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify company',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Suspend a company (Admin only)
     */
    public function suspend(Company $company, Request $request): JsonResponse
    {
        if (!auth()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only admins can suspend companies',
            ], 403);
        }

        if ($company->status === 'suspended') {
            return response()->json([
                'success' => false,
                'message' => 'Company is already suspended',
            ], 400);
        }

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $oldStatus = $company->status;
            $company->status = 'suspended';
            $company->save();

            // Log l'activité
            $company->logActivity('suspended', [
                'suspended_by' => auth()->user()->name,
                'reason' => $request->reason,
                'old_status' => $oldStatus,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Company suspended successfully',
                'data' => $company,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Company suspension error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to suspend company',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Activate a company (Admin only)
     */
    public function activate(Company $company): JsonResponse
    {
        if (!auth()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only admins can activate companies',
            ], 403);
        }

        if ($company->status === 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Company is already active',
            ], 400);
        }

        try {
            DB::beginTransaction();

            $oldStatus = $company->status;
            $company->status = 'active';
            $company->save();

            // Log l'activité
            $company->logActivity('activated', [
                'activated_by' => auth()->user()->name,
                'old_status' => $oldStatus,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Company activated successfully',
                'data' => $company,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Company activation error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to activate company',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}