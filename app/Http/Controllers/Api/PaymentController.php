<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Payment;

class PaymentController   extends \Illuminate\Routing\Controller
{
    public function process(Request $request)
    {
        $request->validate([
            'ticket_id' => 'required|exists:tickets,id',
            'amount' => 'required|numeric',
            'method' => 'required|in:mobile_money,card',
        ]);

        $payment = Payment::create($request->all() + ['status' => 'pending', 'transaction_id' => Str::random(10)]);

        // Simulate payment processing
        $payment->status = 'success';
        $payment->save();

        $ticket = $payment->ticket;
        $ticket->status = 'confirmed';
        $ticket->save();

        return $payment;
    }

    public function callback(Request $request)
    {
        // Handle webhook from payment gateway
        // Validate and update payment status
        return response()->json(['message' => 'Callback received']);
    }
}