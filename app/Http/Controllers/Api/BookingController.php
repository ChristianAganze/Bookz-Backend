<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $bookings = auth()->user()->bookings()->with('room.hotel')->get();
        return response()->json($bookings);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        $room = Room::findOrFail($validated['room_id']);
        
        // Business Logic: 25% deposit
        $depositAmount = $room->price_total * 0.25;

        // Ensure amount is multiple of 5 as per documentation
        $depositAmount = floor($depositAmount / 5) * 5;

        $booking = Booking::create([
            'user_id' => auth()->id(),
            'room_id' => $validated['room_id'],
            'deposit_amount' => $depositAmount,
            'status' => 'pending',
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
        ]);

        $transactionId = 'BZZ' . $booking->id . 'T' . time();

        // CinetPay Initialization
        $response = \Illuminate\Support\Facades\Http::post('https://api-checkout.cinetpay.com/v2/payment', [
            'apikey' => env('CINETPAY_API_KEY'),
            'site_id' => env('CINETPAY_SITE_ID'),
            'transaction_id' => $transactionId,
            'amount' => (int)$depositAmount,
            'currency' => 'XAF',
            'description' => 'Acompte pour ' . $room->name,
            'notify_url' => route('api.payment.notify'),
            'return_url' => route('api.payment.return'),
            'channels' => 'ALL',
            'metadata' => (string)$booking->id,
            'customer_name' => auth()->user()->name,
            'customer_surname' => auth()->user()->name, // Defaulting to name if surname not present
            'customer_email' => auth()->user()->email,
            'customer_phone_number' => '+237600000000', // Placeholder or add to user profile
            'customer_address' => 'Local Address',
            'customer_city' => 'Douala',
            'customer_country' => 'CM',
            'customer_state' => 'CM',
            'customer_zip_code' => '00237',
        ]);

        if ($response->successful() && $response->json('code') == '201') {
            return response()->json([
                'message' => 'Booking created. Redirect to payment.',
                'booking' => $booking,
                'payment_token' => $response->json('data.payment_token'),
                'payment_url' => $response->json('data.payment_url')
            ], 201);
        }

        return response()->json([
            'message' => 'Booking created but CinetPay initialization failed.',
            'booking' => $booking,
            'error' => $response->json()
        ], 201);
    }
}
