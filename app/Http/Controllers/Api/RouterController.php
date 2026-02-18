<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Router as BusRoute;
use App\Models\BusCompany;

class RouterController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of routes
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        
        $query = BusRoute::with('company');
        
        // Recherche
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('from_location', 'like', "%{$search}%")
                  ->orWhere('to_location', 'like', "%{$search}%");
            });
        }
        
        // Filtre par compagnie
        if ($request->has('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        
        $routes = $query->latest()->paginate($perPage);
        
        return response()->json([
            'data' => $routes->items(),
            'meta' => [
                'total' => $routes->total(),
                'per_page' => $routes->perPage(),
                'current_page' => $routes->currentPage(),
                'last_page' => $routes->lastPage(),
            ],
        ]);
    }

    /**
     * Search routes
     */
    public function search(Request $request)
    {
        $query = BusRoute::with('company');

        if ($request->has('from')) {
            $query->where('from_location', 'like', "%{$request->from}%");
        }

        if ($request->has('to')) {
            $query->where('to_location', 'like', "%{$request->to}%");
        }
        
        if ($request->has('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        $routes = $query->get();
        
        return response()->json([
            'data' => $routes,
        ]);
    }

    /**
     * Store a newly created route
     */
    public function store(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:bus_companies,id',
            'from_location' => 'required|string|max:255',
            'to_location' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
        ]);

        $route = BusRoute::create([
            'company_id' => $request->company_id,
            'from_location' => $request->from_location,
            'to_location' => $request->to_location,
            'price' => $request->price,
        ]);
        
        $route->load('company');

        return response()->json([
            'data' => $route,
            'message' => 'Route created successfully',
        ], 201);
    }

    /**
     * Display the specified route
     */
    public function show($id)
    {
        $route = BusRoute::with(['company', 'schedules'])->findOrFail($id);
        
        return response()->json([
            'data' => $route,
        ]);
    }

    /**
     * Update the specified route
     */
    public function update(Request $request, $id)
    {
        $route = BusRoute::findOrFail($id);
        
        $request->validate([
            'company_id' => 'sometimes|exists:bus_companies,id',
            'from_location' => 'sometimes|string|max:255',
            'to_location' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
        ]);

        $route->update($request->only([
            'company_id',
            'from_location',
            'to_location',
            'price',
        ]));
        
        $route->load('company');

        return response()->json([
            'data' => $route,
            'message' => 'Route updated successfully',
        ]);
    }

    /**
     * Remove the specified route
     */
    public function destroy($id)
    {
        $route = BusRoute::findOrFail($id);
        $route->delete();

        return response()->json([
            'message' => 'Route deleted successfully',
        ]);
    }
}
