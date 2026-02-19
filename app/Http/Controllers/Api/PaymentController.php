<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * Handle CinetPay notification (IPN).
     */
    public function notify(Request $request)
    {
        $cpm_site_id = $request->input('cpm_site_id');
        $cpm_trans_id = $request->input('cpm_trans_id');

        Log::info('CinetPay Notification received', $request->all());

        // Verification call to CinetPay
        $response = \Illuminate\Support\Facades\Http::post('https://api-checkout.cinetpay.com/v2/payment/check', [
            'apikey' => env('CINETPAY_API_KEY'),
            'site_id' => env('CINETPAY_SITE_ID'),
            'transaction_id' => $cpm_trans_id
        ]);

        if ($response->successful() && $response->json('code') == '00') {
            $data = $response->json('data');
            if ($data['status'] == 'ACCEPTED') {
                // Success
                // transaction_id format was BZZ{booking_id}T{time}
                // or metadata contains booking_id
                $bookingId = $data['metadata'];
                $booking = Booking::find($bookingId);
                if ($booking) {
                    $booking->status = 'paid';
                    $booking->save();
                    Log::info("Booking $bookingId marked as paid.");
                    return response()->json(['status' => 'success']);
                }
            }
        }

        Log::error('CinetPay Verification failed or payment not accepted', ['response' => $response->json()]);
        return response()->json(['status' => 'error'], 400);
    }

    /**
     * Handle CinetPay return (user redirect).
     */
    public function return(Request $request)
    {
        return response()->json(['message' => 'Payment return reached. Check your booking status.']);
    }
}
