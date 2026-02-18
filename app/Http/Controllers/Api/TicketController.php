<?php

namespace App\Http\Controllers\Api;

use App\Models\Schedule;
use Illuminate\Http\Request;
use App\Models\Ticket;
use Illuminate\Support\Str;
use Carbon\Carbon;

use Illuminate\Validation\Validator;
class TicketController  extends \Illuminate\Routing\Controller
{
    public function indez()
    {
        return Ticket::all();
    }

public function getTicketsByUser($user_id)
{
    $tickets = Ticket::where('user_id', $user_id)->get();

    return response()->json([
        'success' => true,
        'data' => $tickets
    ]);
}



    public function indexByUser($userId)
    {
        return Ticket::where('user_id', $userId)->get();
    }

    public function storez(Request $request)
    {
        $request->validate([
            'schedule' => 'required',
        ]);

        $ticket = Ticket::create([
            'user_id' => $request->user()->id,
            'schedule' => $request->schedule,
            'reference' => 'A' . Str::random(5),
            'qr_code' => 'https://chart.googleapis.com/chart?cht=qr&chs=200x200&chl=' . Str::random(10), // Simulate QR
            'status' => 'pending',
        ]);

        return $ticket;
    }

    public function showz($id)
    {
        return Ticket::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);
        $ticket->update($request->all());

        return $ticket;
    }

    public function destroy($id)
    {
        Ticket::findOrFail($id)->delete();

        return response()->json(['message' => 'Ticket deleted']);
    }






     public function store(Request $request)
    {


        // dd('je suis dans store') ;
       $validated = $request->validate([
        'schedule_id'     => 'required',
        'company_name'    => 'required|string|max:255',
        'from_city'       => 'required|string|max:255',
        'to_city'         => 'required|string|max:255',
        'departure_time'  => 'required|date_format:H:i',
        'quantity'        => 'required|integer|min:1|max:10',
        'ticket_type'     => 'required|in:standard,comfort,vip',
        'base_price'      => 'required|numeric|min:0',
        'ticket_type_price' => 'required|numeric|min:0',
        'price_per_ticket'  => 'required|numeric|min:0',
        'subtotal'        => 'required|numeric|min:0',
        'discount'        => 'nullable|numeric|min:0',
        'promo_code'      => 'nullable|string|max:50',
        'total_amount'    => 'required|numeric|min:0',
        'payment_method'  => 'required|in:mobile,card,qr',
        'payment_status'  => 'nullable|in:pending,completed,failed',
        'user_id'         => 'exists:users,id'
    ]);

        try {
            // Vérifier si le schedule est disponible
            // $schedule = Schedule::findOrFail($request->schedule_id);
            
            // Vérifier la disponibilité des places
            // if (!$schedule->hasAvailableSeats($request->quantity)) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Nombre de places insuffisant'
            //     ], 400);
            // }

            // Générer une référence unique
            $reference = Ticket::generateReference();
            // auth()->id(),
            // Générer le QR code
            $qrCodeData = [
                'reference' => $reference,
                'user_id' => "1" ,
                'schedule_id' => $request->schedule_id,
                'company' => $request->company_name,
                'from' => $request->from_city,
                'to' => $request->to_city,
                'date' => $request->travel_date,
                'time' => $request->departure_time,
                'quantity' => $request->quantity,
                'ticket_type' => $request->ticket_type,
                'total_amount' => $request->total_amount,
                'timestamp' => now()->timestamp,
            ];

            $qrCodeContent = json_encode($qrCodeData);
            $qrCodeFileName = 'tickets/qr_' . $reference . '.svg';
            
            // Générer et sauvegarder le QR code
            // $qrCode = QrCode::size(300)->generate($qrCodeContent);
            // Storage::put('public/' . $qrCodeFileName, $qrCode);
            
            // $qrCodeUrl = asset('storage/' . $qrCodeFileName);
//  auth()->id()
            // Créer le ticket
            $ticket = Ticket::create([
                'user_id' =>$request->user_id,
                'schedule_id' => $request->schedule_id,
                'reference' => $reference,
                'company_name' => $request->company_name,
                'from_city' => $request->from_city,
                'to_city' => $request->to_city,
                'travel_date' =>Carbon::now()->format('Y-m-d H:i:s'),
                'departure_time' => $request->departure_time,
                // 'schedule_reference' => $schedule->reference,
                'quantity' => $request->quantity,
                'ticket_type' => $request->ticket_type,
                'base_price' => $request->base_price,
                'ticket_type_price' => $request->ticket_type_price,
                'price_per_ticket' => $request->price_per_ticket,
                'subtotal' => $request->subtotal,
                'discount' => $request->discount ?? 0,
                'promo_code' => $request->promo_code,
                'total_amount' => $request->total_amount,
                'payment_method' => $request->payment_method,
                'payment_status' => $request->payment_status ?? 'pending',
                'qr_code_url' => "ok je texte",
                'status' => 'pending',
                'metadata' => [
                    'created_from' => 'mobile_app',
                    'app_version' => $request->header('X-App-Version', '1.0.0'),
                    'device_info' => $request->header('User-Agent'),
                ],
            ]);

            // Mettre à jour les places disponibles
            // $schedule->decrement('available_seats', $request->quantity);

            return response()->json([
                'success' => true,
                'message' => 'Ticket créé avec succès',
                'data' => $ticket->load('schedule'),
                // 'qr_code_url' => $qrCodeUrl,
                'reference' => $reference,
            ], 201);

        } catch (\Exception $e) {
            // \Log::error('Erreur création ticket: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du ticket',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur est survenue'
            ], 500);
        }
    }

    // Récupérer les tickets de l'utilisateur
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        $status = $request->get('status', '');
        
        $query = Ticket::query()->with(['user', 'company']);
        
        // Recherche
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('from_city', 'like', "%{$search}%")
                  ->orWhere('to_city', 'like', "%{$search}%");
            });
        }
        
        // Filtre par statut
        if ($status) {
            $query->where('status', $status);
        }
        
        // Pagination
        $tickets = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => $tickets->items(),
            'meta' => [
                'total' => $tickets->total(),
                'per_page' => $tickets->perPage(),
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage(),
            ],
        ]);
    }

    // Voir un ticket spécifique
    public function show($id)
    {
        $ticket = Ticket::find($id);

        return response()->json([
            'success' => true,
            'data' => $ticket
        ]);
    }

    // Valider un ticket (pour le conducteur)
    public function validateTicket(Request $request, $reference)
    {
        $ticket = Ticket::where('reference', $reference)->firstOrFail();

        if ($ticket->status !== 'confirmed') {
            return response()->json([
                'success' => false,
                'message' => 'Ticket non confirmé'
            ], 400);
        }

        if ($ticket->status === 'used') {
            return response()->json([
                'success' => false,
                'message' => 'Ticket déjà utilisé'
            ], 400);
        }

        $ticket->update([
            'status' => 'used',
            'metadata' => array_merge($ticket->metadata ?? [], [
                'validated_at' => now()->toDateTimeString(),
                'validated_by' => auth()->id(),
            ])
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket validé avec succès',
            'data' => $ticket
        ]);
    }

    // Annuler un ticket
    public function cancel(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);
        
        $ticket = Ticket::findOrFail($id);
        
        // Vérifier les permissions
        if (auth()->user()->role !== 'admin' && $ticket->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }
        
        // Vérifier si le ticket peut être annulé
        if ($ticket->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Ce ticket est déjà annulé'
            ], 400);
        }
        
        if ($ticket->status === 'used') {
            return response()->json([
                'success' => false,
                'message' => 'Impossible d\'annuler un ticket déjà utilisé'
            ], 400);
        }
        
        $ticket->update([
            'status' => 'cancelled',
            'metadata' => array_merge($ticket->metadata ?? [], [
                'cancelled_at' => now()->toDateTimeString(),
                'cancelled_by' => auth()->id(),
                'cancellation_reason' => $request->reason,
            ])
        ]);
        
        // Remettre les places disponibles si schedule existe
        if ($ticket->schedule) {
            $ticket->schedule->increment('available_seats', $ticket->quantity);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'Ticket annulé avec succès',
            'data' => $ticket
        ]);
    }
    
    /**
     * Renvoyer l'email de confirmation du ticket
     */
    public function resendEmail($id)
    {
        $ticket = Ticket::findOrFail($id);
        
        // Vérifier les permissions
        if (auth()->user()->role !== 'admin' && $ticket->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }
        
        if ($ticket->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Impossible d\'envoyer un email pour un ticket annulé'
            ], 400);
        }
        
        // TODO: Implémenter l'envoi d'email
        // Mail::to($ticket->user->email)->send(new TicketConfirmation($ticket));
        
        return response()->json([
            'success' => true,
            'message' => 'Email renvoyé avec succès'
        ]);
    }

    // Annuler un ticket (ancienne méthode - à garder pour compatibilité)
    public function cancelOld($id)
    {
        $ticket = Ticket::where('user_id', auth()->id())
            ->where('status', '!=', 'used')
            ->findOrFail($id);

        // Vérifier si l'annulation est possible (par exemple, 2h avant le départ)
        $canCancel = $this->canCancelTicket($ticket);
        
        if (!$canCancel) {
            return response()->json([
                'success' => false,
                'message' => 'Annulation impossible. Trop proche de l\'heure de départ.'
            ], 400);
        }

        $ticket->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        // Remboursement selon la politique d'annulation
        $refundAmount = $this->calculateRefund($ticket);
        
        // Remettre les places disponibles
        $ticket->schedule->increment('available_seats', $ticket->quantity);

        return response()->json([
            'success' => true,
            'message' => 'Ticket annulé avec succès',
            'refund_amount' => $refundAmount,
            'data' => $ticket
        ]);
    }

    private function canCancelTicket(Ticket $ticket)
    {
        $departureDateTime = \Carbon\Carbon::parse($ticket->travel_date . ' ' . $ticket->departure_time);
        $hoursBeforeDeparture = now()->diffInHours($departureDateTime, false);
        
        // Permettre l'annulation jusqu'à 2 heures avant le départ
        return $hoursBeforeDeparture >= 2;
    }

    private function calculateRefund(Ticket $ticket)
    {
        $departureDateTime = \Carbon\Carbon::parse($ticket->travel_date . ' ' . $ticket->departure_time);
        $hoursBeforeDeparture = now()->diffInHours($departureDateTime, false);
        
        if ($hoursBeforeDeparture >= 24) {
            // Remboursement complet si > 24h avant
            return $ticket->total_amount * 0.9; // 10% de frais
        } elseif ($hoursBeforeDeparture >= 2) {
            // Remboursement partiel si 2-24h avant
            return $ticket->total_amount * 0.5; // 50% de remboursement
        }
        
        return 0; // Pas de remboursement
    }
}