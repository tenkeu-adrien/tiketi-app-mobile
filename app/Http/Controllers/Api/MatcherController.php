<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\Matcher;
use App\Models\User;
// use App\Http\Resources\SuggestedUserResource;

class MatcherController   extends \Illuminate\Routing\Controller
{

private function getUserLocation($user)
{

    if ($user->tickets && $user->tickets->isNotEmpty()) {
        $firstTicket = $user->tickets->first();
        return $firstTicket->from_city . ' → ' . $firstTicket->to_city;
    }
    
    return 'Non spécifié';



}

private function getUserNextTripDates($user)
{
    $date = $user->tickets->first()?->travel_date;

    return $date?->format('d/m/Y H:i') ?? 'Date à confirmer';
}



public function index(Request $request)
    {
        try {
            $currentUserId =  21;  // ← utilise Auth quand prêt

            $users = User::query()
                ->where('id', '!=', $currentUserId)
                ->whereHas('tickets', function ($q) {
                    $q->whereIn('status', ['pending', 'confirmed']);
                })
                ->with(['tickets' => function ($q) {
                    $q->whereIn('status', ['pending', 'confirmed'])
                      ->select([
                          'id',
                          'user_id',
                          'from_city',
                          'to_city',
                          'travel_date',        // datetime
                          'departure_time',     // time
                          // ajoute d'autres champs si besoin : company_name, ticket_type, etc.
                      ])
                      ->orderBy('travel_date', 'asc');  // optionnel : les plus proches en premier
                }])
                ->select([
                    'id',
                    'name',
                    'email',
                    'phone',
                    'interests',           // json/array
                    'travel_style',
                    'meta',                // si tu y mets l'âge ou autre
                    // ajoute 'avatar' si tu as ce champ
                ])
                ->get();

            // On ajoute un champ virtuel "avatar" par défaut si absent
            $users->each(function ($user) {
                $user->avatar = $user->meta['avatar'] ?? 
                                'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=800';
            });

            return response()->json([
                'success' => true,
                'data'    => $users,           // ← users avec tickets inclus
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => 'Erreur serveur',
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),   // utile en dev seulement
            ], 500);
        }
    }







   public function store(Request $request , $id)
{
    try {
        $validated = $request->validate([
            'matched_user_id' => 'required|exists:users,id',
        ]);

        // Utilisez l'utilisateur authentifié
        // $user_id = auth()->id();
    
        
        // Vérifiez si le match existe déjà
        $existingMatch = Matcher::where('user_id', $id)
            ->where('matched_user_id', $validated['matched_user_id'])
            ->first();
            
        if ($existingMatch) {
            return response()->json([
                'success' => false,
                'error' => 'Match déjà existant',
            ], 409);
        }

        $match = Matcher::create([
            'user_id' => $id,
            'matched_user_id' => $validated['matched_user_id'],
            'status' => 'pending', // ← N'oubliez pas le status
            'compatibility_score' => rand(50, 100),
        ]);

        return response()->json([
            'success' => true,
            'data' => $match,
        ]);
        
    } catch (\Throwable $th) {
        \Log::error('Erreur création match', [
            'error' => $th->getMessage(),
            'trace' => $th->getTraceAsString()
        ]);
        
        return response()->json([
            'success' => false,
            'error' => 'Erreur lors de la création du match',
            'message' => $th->getMessage(),
        ], 500);
    }
}

    public function accept($id)
    {
        $match = Matcher::findOrFail($id);
        $match->status = 'accepted';
        $match->save();

        return $match;
    }

    public function reject($id)
    {
        $match = Matcher::findOrFail($id);
        $match->status = 'rejected';
        $match->save();

        return $match;
    }

    public function show($id)
    {
        return Matcher::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $match = Matcher::findOrFail($id);
        $match->update($request->all());

        return $match;
    }

    public function destroy($id)
    {
        Matcher::findOrFail($id)->delete();

        return response()->json(['message' => 'Match deleted']);
    }
}
