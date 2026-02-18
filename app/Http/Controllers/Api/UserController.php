<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of users
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        $includeStats = $request->get('include_stats', false);

        $query = User::query();

        // Recherche
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Pagination
        $users = $query->latest()->paginate($perPage);

        // Ajouter des stats si demandé
        if ($includeStats) {
            $users->getCollection()->transform(function ($user) {
                $user->tickets_count = $user->tickets()->count();
                $user->total_spent = $user->tickets()
                    ->where('payment_status', 'completed')
                    ->sum('total_amount');
                return $user;
            });
        }

        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    /**
     * Display the specified user
     */
    public function show($id)
    {
        $user = User::findOrFail($id);
        
        // Ajouter des stats
        $user->tickets_count = $user->tickets()->count();
        $user->total_spent = $user->tickets()
            ->where('payment_status', 'completed')
            ->sum('total_amount');
        $user->recent_tickets = $user->tickets()
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'data' => $user,
        ]);
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
            'travel_style' => 'nullable|string|max:100',
            'interests' => 'nullable|array',
            'destinations' => 'nullable|array',
            'availability_status' => 'sometimes|in:disponible,indisponible',
            'profile_visibility' => 'sometimes|in:public,matches_only,private',
            'itinerary_visibility' => 'sometimes|in:public,matches_only,private',
        ]);

        $user->update($request->all());

        return response()->json([
            'data' => $user,
            'message' => 'User updated successfully',
        ]);
    }

    /**
     * Remove the specified user
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
        ]);
    }
}
