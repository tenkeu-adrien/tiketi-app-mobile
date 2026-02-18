<?php
namespace App\Http\Controllers\Api;

use App\Models\Itinerary;
use Illuminate\Http\Request;

class ItineraryController  extends \Illuminate\Routing\Controller
{
    // GET /api/itineraries - Liste des itinéraires (pour le feed)
    public function index(Request $request)
    {
        $itineraries = Itinerary::with('user')
            ->where('status', 'published')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return response()->json($itineraries);
    }
    
    // GET /api/itineraries/search - Recherche
    public function search(Request $request)
    {
        $query = Itinerary::with('user')
            ->where('status', 'published');
        
        if ($request->has('q')) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', '%'.$request->q.'%')
                  ->orWhere('origin', 'like', '%'.$request->q.'%')
                  ->orWhere('destination', 'like', '%'.$request->q.'%');
            });
        }
        
        return response()->json($query->get());
    }
    
    // POST /api/itineraries - Créer un itinéraire
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'origin' => 'required|string|max:100',
            'destination' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
           'user_id' => 'required|exists:users,id', // Simple et direct
        'places_available' => 'nullable|integer|min:1|max:10'
        ]);
        
           $itinerary = Itinerary::create($validated + ['status' => 'published']);
    
    $itinerary->load('user');
    
    return response()->json([
        'message' => 'Itinéraire créé avec succès',
        'itinerary' => $itinerary
    ], 201);
;
    }
    
    // GET /api/itineraries/{id} - Détails
    public function show($id)
    {
        $itinerary = Itinerary::with('user')->findOrFail($id);
        return response()->json($itinerary);
    }
}