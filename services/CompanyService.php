<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompanyService
{
    /**
     * Create a new company with initial configuration.
     */
    public function createCompany(array $data, User $creator): Company
    {
        return DB::transaction(function () use ($data, $creator) {
            // Créer la compagnie
            $company = new Company();
            $company->fill($data);
            $company->created_by = $creator->id;
            $company->slug = Str::slug($data['name']);
            
            // Upload du logo si fourni
            if (isset($data['logo']) && $data['logo']->isValid()) {
                $path = $data['logo']->store('company-logos', 'public');
                $company->logo_path = $path;
            }
            
            $company->save();
            
            // Ajouter le créateur comme owner
            $company->addUser($creator, 'owner', ['*']);
            
            // Créer les paramètres par défaut
            $this->createDefaultSettings($company);
            
            // Log l'activité
            $company->logActivity('created', [], $creator);
            
            return $company;
        });
    }
    
    /**
     * Update company information.
     */
    public function updateCompany(Company $company, array $data, User $updater): Company
    {
        return DB::transaction(function () use ($company, $data, $updater) {
            $oldStatus = $company->status;
            
            // Mettre à jour les champs
            $company->fill($data);
            
            // Mettre à jour le logo si fourni
            if (isset($data['logo']) && $data['logo']->isValid()) {
                // Supprimer l'ancien logo
                if ($company->logo_path) {
                    Storage::disk('public')->delete($company->logo_path);
                }
                
                $path = $data['logo']->store('company-logos', 'public');
                $company->logo_path = $path;
            }
            
            $company->save();
            
            // Log l'activité
            $company->logActivity('updated', [], $updater);
            
            // Log le changement de statut si nécessaire
            if ($oldStatus !== $company->status) {
                $company->logActivity('status_changed', [
                    'old_status' => $oldStatus,
                    'new_status' => $company->status,
                ], $updater);
            }
            
            return $company;
        });
    }
    
    /**
     * Delete company (soft delete).
     */
    public function deleteCompany(Company $company, User $deleter): bool
    {
        return DB::transaction(function () use ($company, $deleter) {
            // Soft delete la compagnie
            $company->delete();
            
            // Désactiver tous les utilisateurs
            $company->users()->update(['company_users.status' => 'inactive']);
            
            // Log l'activité
            $company->logActivity('deleted', [], $deleter);
            
            return true;
        });
    }
    
    /**
     * Verify company.
     */
    public function verifyCompany(Company $company, User $verifier): Company
    {
        return DB::transaction(function () use ($company, $verifier) {
            $company->is_verified = true;
            $company->verified_at = now();
            $company->verified_by = $verifier->id;
            $company->save();
            
            $company->logActivity('verified', [], $verifier);
            
            return $company;
        });
    }
    
    /**
     * Create default settings for a company.
     */
    protected function createDefaultSettings(Company $company): void
    {
        $defaultSettings = [
            [
                'key' => 'ticket_confirmation_email',
                'value' => true,
                'type' => 'boolean',
                'group' => 'notifications',
                'is_public' => false,
            ],
            [
                'key' => 'ticket_confirmation_sms',
                'value' => true,
                'type' => 'boolean',
                'group' => 'notifications',
                'is_public' => false,
            ],
            [
                'key' => 'auto_confirm_tickets',
                'value' => true,
                'type' => 'boolean',
                'group' => 'tickets',
                'is_public' => false,
            ],
            [
                'key' => 'allow_ticket_cancellation',
                'value' => true,
                'type' => 'boolean',
                'group' => 'tickets',
                'is_public' => true,
            ],
            [
                'key' => 'cancellation_deadline_hours',
                'value' => 24,
                'type' => 'integer',
                'group' => 'tickets',
                'is_public' => true,
            ],
            [
                'key' => 'refund_percentage',
                'value' => 80,
                'type' => 'integer',
                'group' => 'payments',
                'is_public' => true,
            ],
            [
                'key' => 'timezone',
                'value' => 'Africa/Abidjan',
                'type' => 'string',
                'group' => 'general',
                'is_public' => false,
            ],
            [
                'key' => 'language',
                'value' => 'fr',
                'type' => 'string',
                'group' => 'general',
                'is_public' => false,
            ],
        ];
        
        foreach ($defaultSettings as $setting) {
            $company->settings()->create($setting);
        }
    }
    
    /**
     * Get company statistics.
     */
    public function getStatistics(Company $company, string $period = 'month'): array
    {
        $now = now();
        
        switch ($period) {
            case 'day':
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;
            case 'week':
                $startDate = $now->copy()->startOfWeek();
                $endDate = $now->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
            case 'year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
            default:
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
        }
        
        return [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'tickets_count' => $company->tickets()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count(),
            'tickets_revenue' => $company->tickets()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('total_amount'),
            'new_users' => $company->users()
                ->whereBetween('company_users.joined_at', [$startDate, $endDate])
                ->count(),
            'active_schedules' => $company->schedules()
                ->whereBetween('travel_date', [$startDate, $endDate])
                ->where('status', 'scheduled')
                ->count(),
            'average_rating' => $company->reviews()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->avg('rating'),
        ];
    }
    
    /**
     * Generate financial report for company.
     */
    public function generateFinancialReport(Company $company, array $dates): array
    {
        $startDate = $dates['start_date'] ?? now()->startOfMonth();
        $endDate = $dates['end_date'] ?? now()->endOfMonth();
        
        $tickets = $company->tickets()
            ->with(['payments'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();
        
        $totalRevenue = $tickets->sum('total_amount');
        $totalCommission = $totalRevenue * ($company->commission_rate / 100);
        $netRevenue = $totalRevenue - $totalCommission;
        
        $paymentMethods = $tickets->flatMap(function ($ticket) {
            return $ticket->payments->pluck('method');
        })->countBy();
        
        return [
            'period' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
            'summary' => [
                'total_tickets' => $tickets->count(),
                'total_revenue' => $totalRevenue,
                'total_commission' => $totalCommission,
                'net_revenue' => $netRevenue,
                'average_ticket_price' => $tickets->avg('total_amount'),
            ],
            'payment_methods' => $paymentMethods,
            'daily_revenue' => $this->getDailyRevenue($company, $startDate, $endDate),
            'top_routes' => $this->getTopRoutes($company, $startDate, $endDate),
        ];
    }
    
    /**
     * Get daily revenue breakdown.
     */
    protected function getDailyRevenue(Company $company, $startDate, $endDate): array
    {
        return $company->tickets()
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as tickets_count'),
                DB::raw('SUM(total_amount) as revenue')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();
    }
    
    /**
     * Get top performing routes.
     */
    protected function getTopRoutes(Company $company, $startDate, $endDate): array
    {
        return $company->tickets()
            ->select(
                'from_city',
                'to_city',
                DB::raw('COUNT(*) as tickets_count'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('AVG(total_amount) as average_price')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('from_city', 'to_city')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->toArray();
    }
}