<?php

use App\Http\Controllers\Api\MatcherController;
use App\Http\Controllers\Api\RouterController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\BusCompanyController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\ItineraryController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\CompanyController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ============================================
// ROUTES PUBLIQUES (Sans authentification)
// ============================================

// Authentification
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Routes publiques pour mobile app
Route::get('/user/{id}', [UserController::class, 'show']);
Route::get('/suggested-matches', [MatcherController::class, 'index']);
Route::put('/profile/{id}', [UserController::class, 'update']);
Route::get('/tickets/user/{user_id}', [TicketController::class, 'getTicketsByUser']);

// Itinéraires publics
Route::apiResource('itineraries', ItineraryController::class)->only(['index', 'store', 'show']);
Route::get('/itineraries/search', [ItineraryController::class, 'search']);

// Matches publics
Route::get('/matches', [MatcherController::class, 'index']);
Route::post('/matches/request/{id}', [MatcherController::class, 'store']);
Route::post('/matches/{id}/accept', [MatcherController::class, 'accept']);
Route::post('/matches/{id}/reject', [MatcherController::class, 'reject']);

// Tickets et Posts publics
Route::apiResource('tickets', TicketController::class);
Route::apiResource('posts', PostController::class);

// Invitations publiques
// Route::get('/company-invitations/{token}', [CompanyInvitationController::class, 'show']);
// Route::post('/company-invitations/{token}/accept', [CompanyInvitationController::class, 'accept']);

// ============================================
// ROUTES PROTÉGÉES (Avec authentification)
// ============================================

Route::middleware('auth:sanctum')->group(function () {
    
    // Déconnexion
    Route::post('/logout', [AuthController::class, 'logout']);

    // ============================================
    // DASHBOARD (Admin & Company)
    // ============================================
    Route::prefix('dashboard')->group(function () {
        Route::get('/stats', [DashboardController::class, 'stats']);
        Route::get('/revenue', [DashboardController::class, 'revenueChart']);
        Route::get('/tickets', [DashboardController::class, 'ticketsChart']);
        Route::get('/activities', [DashboardController::class, 'recentActivities']);
        Route::get('/top-companies', [DashboardController::class, 'topCompanies']);
    });

    // ============================================
    // ROLES & PERMISSIONS
    // ============================================
    Route::prefix('roles')->group(function () {
        Route::get('/permissions', [App\Http\Controllers\Api\RoleController::class, 'permissions']);
        Route::get('/role-permissions', [App\Http\Controllers\Api\RoleController::class, 'rolePermissions']);
        Route::get('/my-permissions', [App\Http\Controllers\Api\RoleController::class, 'myPermissions']);
        Route::get('/my-companies-roles', [App\Http\Controllers\Api\RoleController::class, 'myCompaniesWithRoles']);
        Route::post('/check-permission', [App\Http\Controllers\Api\RoleController::class, 'checkPermission']);
        Route::get('/available-roles', [App\Http\Controllers\Api\RoleController::class, 'roles']);
    });

    // ============================================
    // USERS
    // ============================================
    Route::middleware(['role:admin,company'])->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{id}', [UserController::class, 'show']);
    });
 
    // ============================================
    // PROFILES
    // ============================================
    Route::post('/profiles/visibility', [ProfileController::class, 'updateVisibility']);
    Route::get('/profiles/{id}/matches', [ProfileController::class, 'getMatches']);

    // ============================================
    // ROUTES (Trajets)
    // ============================================
    Route::get('/routes/search', [RouterController::class, 'search']);
    Route::apiResource('routes', RouterController::class);

    // ============================================
    // SCHEDULES (Horaires)
    // ============================================
    Route::get('/schedules/route/{routeId}', [ScheduleController::class, 'indexByRoute']);
    Route::apiResource('schedules', ScheduleController::class);

    // ============================================
    // TICKETS
    // ============================================
    Route::get('/tickets/user/{userId}', [TicketController::class, 'indexByUser']);
    Route::post('/tickets/{id}/cancel', [TicketController::class, 'cancel']);
    Route::post('/tickets/{id}/resend-email', [TicketController::class, 'resendEmail']);
    Route::post('/tickets/{reference}/validate', [TicketController::class, 'validateTicket']);

    // ============================================
    // PAYMENTS
    // ============================================
    Route::post('/payments/process', [PaymentController::class, 'process']);
    Route::post('/payments/callback', [PaymentController::class, 'callback']);

    // ============================================
    // MATCHES
    // ============================================
    Route::post('/matches/request', [MatcherController::class, 'store']);
    Route::post('/matches/{id}/accept', [MatcherController::class, 'accept']);
    Route::post('/matches/{id}/reject', [MatcherController::class, 'reject']);
    Route::apiResource('matches', MatcherController::class);

    // ============================================
    // COMPANIES (Compagnies)
    // ============================================
    Route::prefix('companies')->group(function () {
        Route::get('/', [CompanyController::class, 'index']);
        Route::post('/', [CompanyController::class, 'store']);
        Route::get('/my-companies', [CompanyController::class, 'myCompanies']);
        Route::get('/export', [CompanyController::class, 'export']);
        
        Route::prefix('{company}')->group(function () {
            Route::get('/', [CompanyController::class, 'show']);
            Route::put('/', [CompanyController::class, 'update']);
            Route::delete('/', [CompanyController::class, 'destroy']);
            
            // Statistiques et données
            Route::get('/stats', [CompanyController::class, 'stats']);
            Route::get('/recent-tickets', [CompanyController::class, 'recentTickets']);
            Route::get('/activities', [CompanyController::class, 'activities']);
            
            // Gestion des utilisateurs
            Route::get('/users', [CompanyController::class, 'users']);
            Route::post('/users', [CompanyController::class, 'addUser']);
            Route::delete('/users/{user}', [CompanyController::class, 'removeUser']);
            Route::put('/users/{user}/role', [CompanyController::class, 'updateUserRole']);
            
            // Invitations
            Route::post('/invitations', [CompanyController::class, 'inviteUser']);
        });
    });
    
    // ============================================
    // ADMIN ROUTES (Réservé aux admins)
    // ============================================
    Route::prefix('admin')->middleware(['role:admin'])->group(function () {
        // Dashboard admin
        Route::get('/dashboard/{companyId}', [AdminController::class, 'dashboard']);
        
        // Gestion des compagnies
        Route::post('/companies/{company}/verify', [CompanyController::class, 'verify']);
        Route::post('/companies/{company}/suspend', [CompanyController::class, 'suspend']);
        Route::post('/companies/{company}/activate', [CompanyController::class, 'activate']);
        
        // Statistiques globales
        Route::get('/stats/global', [AdminController::class, 'globalStats']);
        Route::get('/stats/companies', [AdminController::class, 'companiesStats']);
        Route::get('/stats/revenue', [AdminController::class, 'revenueStats']);
    });
});
