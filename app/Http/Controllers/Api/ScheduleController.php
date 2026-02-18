<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Schedule;
use App\Models\Router;

class ScheduleController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of schedules
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        
        $query = Schedule::with(['route.company']);
        
        // Filtre par date
        if ($request->has('date')) {
            $query->whereDate('date', $request->date);
        }
        
        // Filtre par route
        if ($request->has('route_id')) {
            $query->where('route_id', $request->route_id);
        }
        
        // Filtre par disponibilité
        if ($request->has('available_only')) {
            $query->where('available_seats', '>', 0);
        }
        
        $schedules = $query->latest('date')->latest('time')->paginate($perPage);
        
        return response()->json([
            'data' => $schedules->items(),
            'meta' => [
                'total' => $schedules->total(),
                'per_page' => $schedules->perPage(),
                'current_page' => $schedules->currentPage(),
                'last_page' => $schedules->lastPage(),
            ],
        ]);
    }

    /**
     * Get schedules by route
     */
    public function indexByRoute($routeId)
    {
        $schedules = Schedule::where('route_id', $routeId)
            ->with('route.company')
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->orderBy('time')
            ->get();
            
        return response()->json([
            'data' => $schedules,
        ]);
    }

    /**
     * Store a newly created schedule
     */
    public function store(Request $request)
    {
        $request->validate([
            'route_id' => 'required|exists:routers,id',
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i',
            'available_seats' => 'required|integer|min:1|max:100',
        ]);

        // Vérifier qu'il n'existe pas déjà un horaire pour cette route à cette date/heure
        $exists = Schedule::where('route_id', $request->route_id)
            ->where('date', $request->date)
            ->where('time', $request->time)
            ->exists();
            
        if ($exists) {
            return response()->json([
                'message' => 'A schedule already exists for this route at this date and time',
            ], 422);
        }

        $schedule = Schedule::create([
            'route_id' => $request->route_id,
            'date' => $request->date,
            'time' => $request->time,
            'available_seats' => $request->available_seats,
        ]);
        
        $schedule->load('route.company');

        return response()->json([
            'data' => $schedule,
            'message' => 'Schedule created successfully',
        ], 201);
    }

    /**
     * Display the specified schedule
     */
    public function show($id)
    {
        $schedule = Schedule::with(['route.company', 'tickets'])->findOrFail($id);
        
        // Ajouter des stats
        $schedule->booked_seats = $schedule->tickets()->sum('quantity');
        $schedule->remaining_seats = $schedule->available_seats - $schedule->booked_seats;
        
        return response()->json([
            'data' => $schedule,
        ]);
    }

    /**
     * Update the specified schedule
     */
    public function update(Request $request, $id)
    {
        $schedule = Schedule::findOrFail($id);
        
        $request->validate([
            'route_id' => 'sometimes|exists:routers,id',
            'date' => 'sometimes|date|after_or_equal:today',
            'time' => 'sometimes|date_format:H:i',
            'available_seats' => 'sometimes|integer|min:1|max:100',
        ]);
        
        // Vérifier qu'on ne réduit pas les sièges en dessous du nombre déjà réservé
        if ($request->has('available_seats')) {
            $bookedSeats = $schedule->tickets()->sum('quantity');
            if ($request->available_seats < $bookedSeats) {
                return response()->json([
                    'message' => "Cannot reduce seats below {$bookedSeats} (already booked)",
                ], 422);
            }
        }

        $schedule->update($request->only([
            'route_id',
            'date',
            'time',
            'available_seats',
        ]));
        
        $schedule->load('route.company');

        return response()->json([
            'data' => $schedule,
            'message' => 'Schedule updated successfully',
        ]);
    }

    /**
     * Remove the specified schedule
     */
    public function destroy($id)
    {
        $schedule = Schedule::findOrFail($id);
        
        // Vérifier qu'il n'y a pas de tickets réservés
        $ticketsCount = $schedule->tickets()->count();
        if ($ticketsCount > 0) {
            return response()->json([
                'message' => "Cannot delete schedule with {$ticketsCount} booked tickets",
            ], 422);
        }
        
        $schedule->delete();

        return response()->json([
            'message' => 'Schedule deleted successfully',
        ]);
    }
}
