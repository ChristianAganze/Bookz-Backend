<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class ApiVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_login()
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'user'
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['access_token', 'user']);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password'
        ]);

        $loginResponse->assertStatus(200)
                      ->assertJsonStructure(['access_token']);
    }

    public function test_hotel_crud_operations()
    {
        $user = User::factory()->create(['role' => 'hotel']);
        $token = JWTAuth::fromUser($user);

        // Create
        $response = $this->withHeader('Authorization', "Bearer $token")
                         ->postJson('/api/hotels', [
            'name' => 'Grand Hotel',
            'description_fr' => 'Un grand hôtel',
            'city' => 'Douala',
            'country' => 'Cameroon',
            'category' => 'Luxury'
        ]);

        $response->assertStatus(201);
        $hotelId = $response->json('id');

        // Read
        $this->getJson('/api/hotels')->assertStatus(200)->assertJsonFragment(['name' => 'Grand Hotel']);

        // Update
        $this->withHeader('Authorization', "Bearer $token")
             ->putJson("/api/hotels/$hotelId", ['name' => 'Grand Hotel Updated'])
             ->assertStatus(200);

        // Delete
        $this->withHeader('Authorization', "Bearer $token")
             ->deleteJson("/api/hotels/$hotelId")
             ->assertStatus(200);
    }

    public function test_booking_and_cinetpay_notification()
    {
        $user = User::factory()->create();
        $hotel = Hotel::factory()->create();
        $room = Room::factory()->create(['hotel_id' => $hotel->id, 'price_total' => 100000]);
        $token = JWTAuth::fromUser($user);

        // Mock CinetPay Initialization
        \Illuminate\Support\Facades\Http::fake([
            'https://api-checkout.cinetpay.com/v2/payment' => \Illuminate\Support\Facades\Http::response([
                'code' => '201',
                'data' => [
                    'payment_token' => 'test_token',
                    'payment_url' => 'https://checkout.cinetpay.com/payment/test_token'
                ]
            ], 201),
            'https://api-checkout.cinetpay.com/v2/payment/check' => \Illuminate\Support\Facades\Http::response([
                'code' => '00',
                'data' => [
                    'status' => 'ACCEPTED',
                    'metadata' => '1' // Booking ID
                ]
            ], 200)
        ]);

        // Create Booking
        $response = $this->withHeader('Authorization', "Bearer $token")
                         ->postJson('/api/bookings', [
            'room_id' => $room->id,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['payment_token', 'payment_url']);
        
        $bookingId = $response->json('booking.id');

        // Simulate CinetPay Notification
        $notifyResponse = $this->postJson('/api/payment/notify', [
            'cpm_trans_id' => 'BZZ' . $bookingId . 'T' . time(),
            'cpm_site_id' => env('CINETPAY_SITE_ID'),
        ]);

        $notifyResponse->assertStatus(200);
        $this->assertEquals('paid', \App\Models\Booking::find($bookingId)->status);
    }
}
