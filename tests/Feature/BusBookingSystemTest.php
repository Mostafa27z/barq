<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\City;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\User;
use App\Services\SeatLayoutService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BusBookingSystemTest extends TestCase
{
    use RefreshDatabase;

    private City $cairo;
    private City $alex;
    private City $inactiveCity;
    private Bus $bus;
    private BusRoute $outboundRoute;
    private BusRoute $returnRoute;
    private User $client;
    private User $supervisor;
    private User $otherSupervisor;
    private User $driver;
    private User $admin;
    private User $cs;
    private Trip $outboundTrip;
    private Trip $returnTrip;

    protected function setUp(): void
    {
        parent::setUp();

        $seatService = app(SeatLayoutService::class);

        $this->cairo = City::create(['name' => 'القاهرة', 'code' => 'CAI', 'is_active' => true, 'sort_order' => 1]);
        $this->alex = City::create(['name' => 'الإسكندرية', 'code' => 'ALX', 'is_active' => true, 'sort_order' => 2]);
        $this->inactiveCity = City::create(['name' => 'أسوان', 'code' => 'ASW', 'is_active' => false, 'sort_order' => 3]);

        $this->bus = Bus::create([
            'name' => 'برق إكسبرس',
            'plate_number' => 'أ ب ج 123',
            'total_seats' => 16,
            'columns_layout' => '2x2',
            'seats_list' => $seatService->generateSeats(16, '2x2'),
            'is_active' => true,
        ]);

        $this->outboundRoute = BusRoute::create([
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'distance_km' => 220,
            'duration_minutes' => 180,
            'one_way_price' => 200,
            'round_trip_discount' => 30,
            'is_active' => true,
        ]);

        $this->returnRoute = BusRoute::create([
            'from_city_id' => $this->alex->id,
            'to_city_id' => $this->cairo->id,
            'distance_km' => 220,
            'duration_minutes' => 180,
            'one_way_price' => 200,
            'round_trip_discount' => 30,
            'is_active' => true,
        ]);

        $pass = Hash::make('password123');
        $this->admin = User::factory()->create(['phone' => '01000000001', 'role' => User::ROLE_ADMIN, 'password' => $pass]);
        $this->cs = User::factory()->create(['phone' => '01000000002', 'role' => User::ROLE_CUSTOMER_SERVICE, 'password' => $pass]);
        $this->driver = User::factory()->create(['phone' => '01000000003', 'role' => User::ROLE_DRIVER, 'password' => $pass]);
        $this->supervisor = User::factory()->create(['phone' => '01000000005', 'role' => User::ROLE_SUPERVISOR, 'password' => $pass]);
        $this->otherSupervisor = User::factory()->create(['phone' => '01000000006', 'role' => User::ROLE_SUPERVISOR, 'password' => $pass]);
        $this->client = User::factory()->create(['phone' => '01000000007', 'role' => User::ROLE_CLIENT, 'password' => $pass]);

        $tomorrow = Carbon::today()->addDay();
        $dayAfter = Carbon::today()->addDays(2);

        $this->outboundTrip = Trip::create([
            'trip_code' => 'TRP-OUT-1',
            'bus_route_id' => $this->outboundRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'bus_id' => $this->bus->id,
            'driver_id' => $this->driver->id,
            'supervisor_id' => $this->supervisor->id,
            'departure_date' => $tomorrow->toDateString(),
            'departure_at' => $tomorrow->copy()->setTime(10, 0),
            'arrival_at' => $tomorrow->copy()->setTime(13, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        $this->returnTrip = Trip::create([
            'trip_code' => 'TRP-RET-1',
            'bus_route_id' => $this->returnRoute->id,
            'from_city_id' => $this->alex->id,
            'to_city_id' => $this->cairo->id,
            'bus_id' => $this->bus->id,
            'driver_id' => $this->driver->id,
            'supervisor_id' => $this->supervisor->id,
            'departure_date' => $dayAfter->toDateString(),
            'departure_at' => $dayAfter->copy()->setTime(18, 0),
            'arrival_at' => $dayAfter->copy()->setTime(21, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);
    }

    public function test_cities_endpoint_returns_only_active_cities(): void
    {
        $res = $this->getJson('/api/v1/cities');

        $res->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(2, 'data.cities');
    }

    public function test_booking_dates_returns_strict_3_day_window(): void
    {
        $res = $this->getJson('/api/v1/booking-dates');

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['window_days' => 3],
            ])
            ->assertJsonCount(3, 'data.dates');
    }

    public function test_search_rejects_date_outside_3_day_window_and_inactive_cities(): void
    {
        $day3 = Carbon::today()->addDays(3)->toDateString();

        $outside = $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->alex->id}&date={$day3}");
        $outside->assertStatus(422)->assertJsonValidationErrors(['date']);

        $today = Carbon::today()->toDateString();
        $inactive = $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->inactiveCity->id}&date={$today}");
        $inactive->assertStatus(422)->assertJsonValidationErrors(['to_city_id']);
    }

    public function test_search_rejects_round_trip_return_date_outside_3_day_window(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();
        $day4 = Carbon::today()->addDays(4)->toDateString();

        $res = $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->alex->id}&date={$tomorrow}&trip_type=round_trip&return_date={$day4}");
        $res->assertStatus(422)->assertJsonValidationErrors(['return_date']);
    }

    public function test_client_can_book_one_way_and_prevents_double_seat_booking(): void
    {
        $token = $this->client->createToken('flutter')->plainTextToken;

        $first = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A1'],
                'payment_method' => 'mock_card',
            ]);

        $first->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking' => [
                        'trip_type' => 'one_way',
                        'total_amount' => 200,
                        'payment_status' => 'paid',
                        'status' => 'confirmed',
                    ],
                ],
            ]);

        $duplicate = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A1'],
                'payment_method' => 'mock_card',
            ]);

        $duplicate->assertStatus(422)->assertJsonValidationErrors(['outbound_seats']);
    }

    public function test_client_can_book_round_trip_with_discount_and_both_legs(): void
    {
        $token = $this->client->createToken('flutter')->plainTextToken;

        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'round_trip',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B1', 'B2'],
                'return_trip_id' => $this->returnTrip->id,
                'return_seats' => ['C1', 'C2'],
                'payment_method' => 'mock_wallet',
            ]);

        // Subtotal: (200 + 200) * 2 = 800; Discount: 30 * 2 = 60; Total: 740
        $res->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking' => [
                        'trip_type' => 'round_trip',
                        'seats_count' => 2,
                        'subtotal' => 800,
                        'discount_amount' => 60,
                        'total_amount' => 740,
                    ],
                ],
            ])
            ->assertJsonCount(4, 'data.booking.tickets');
    }

    public function test_cancelling_booking_frees_seat_for_rebooking(): void
    {
        $token = $this->client->createToken('flutter')->plainTextToken;

        $bookingRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A2'],
            ]);

        $ref = $bookingRes->json('data.booking.booking_reference');

        $cancelRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/client/bookings/{$ref}/cancel");
        $cancelRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking' => [
                        'status' => 'cancelled',
                        'payment_status' => 'refunded',
                    ],
                ],
            ]);

        // Rebook same seat A2
        $rebook = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A2'],
            ]);
        $rebook->assertStatus(201);
    }

    public function test_supervisor_can_view_manifest_scan_qr_and_update_trip_status(): void
    {
        $clientToken = $this->client->createToken('client')->plainTextToken;
        $bookingRes = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A3'],
            ]);
        $qrToken = $bookingRes->json('data.booking.tickets.0.qr_token');
        $this->app['auth']->forgetGuards();

        $supToken = $this->supervisor->createToken('supervisor')->plainTextToken;

        $manifestRes = $this->withHeader('Authorization', "Bearer {$supToken}")
            ->getJson("/api/v1/supervisor/trips/{$this->outboundTrip->id}");
        $manifestRes->assertStatus(200)
            ->assertJsonCount(1, 'data.manifest');

        $scanRes = $this->withHeader('Authorization', "Bearer {$supToken}")
            ->postJson('/api/v1/supervisor/tickets/scan', [
                'qr_token' => $qrToken,
                'trip_id' => $this->outboundTrip->id,
            ]);
        $scanRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'ticket' => [
                        'boarding_status' => Ticket::BOARDING_BOARDED,
                    ],
                ],
            ]);

        // Duplicate scan rejected
        $rescan = $this->withHeader('Authorization', "Bearer {$supToken}")
            ->postJson('/api/v1/supervisor/tickets/scan', ['qr_token' => $qrToken]);
        $rescan->assertStatus(422);

        $statusRes = $this->withHeader('Authorization', "Bearer {$supToken}")
            ->patchJson("/api/v1/supervisor/trips/{$this->outboundTrip->id}/status", [
                'status' => 'departed',
            ]);
        $statusRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'trip' => ['status' => 'departed'],
                ],
            ]);
    }

    public function test_unauthorized_supervisor_cannot_scan_other_supervisor_ticket(): void
    {
        $clientToken = $this->client->createToken('client')->plainTextToken;
        $bookingRes = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A4'],
            ]);
        $qrToken = $bookingRes->json('data.booking.tickets.0.qr_token');
        $this->app['auth']->forgetGuards();

        $otherToken = $this->otherSupervisor->createToken('other-sup')->plainTextToken;
        $scanRes = $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->postJson('/api/v1/supervisor/tickets/scan', ['qr_token' => $qrToken]);

        $scanRes->assertStatus(403);
    }

    public function test_web_login_allows_web_roles_and_blocks_client_and_supervisor(): void
    {
        $clientLogin = $this->post('/login', [
            'login' => $this->client->phone,
            'password' => 'password123',
        ]);
        $clientLogin->assertSessionHasErrors('login');
        $this->assertGuest();

        $supLogin = $this->post('/login', [
            'login' => $this->supervisor->phone,
            'password' => 'password123',
        ]);
        $supLogin->assertSessionHasErrors('login');
        $this->assertGuest();

        $adminLogin = $this->post('/login', [
            'login' => $this->admin->phone,
            'password' => 'password123',
        ]);
        $adminLogin->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout');

        $csLogin = $this->post('/login', [
            'login' => $this->cs->phone,
            'password' => 'password123',
        ]);
        $csLogin->assertRedirect('/cs/booking');
        $this->post('/logout');

        $driverLogin = $this->post('/login', [
            'login' => $this->driver->phone,
            'password' => 'password123',
        ]);
        $driverLogin->assertRedirect('/driver/trips');
    }

    public function test_v1_endpoints_respect_lang_option_ar_and_en(): void
    {
        // Booking dates in English
        $datesEn = $this->getJson('/api/v1/booking-dates?lang=en');
        $datesEn->assertStatus(200)
            ->assertHeader('Content-Language', 'en')
            ->assertJson([
                'success' => true,
                'message' => __('api.trips.booking_dates_fetched', [], 'en'),
                'data' => [
                    'dates' => [
                        ['label' => 'Today'],
                        ['label' => 'Tomorrow'],
                        ['label' => 'Day After'],
                    ],
                ],
            ]);

        // Search validation error in English
        $day3 = Carbon::today()->addDays(3)->toDateString();
        $outsideEn = $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->alex->id}&date={$day3}&lang=en");
        $outsideEn->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => __('api.validation_error', [], 'en'),
                'errors' => [
                    'date' => [__('api.bookings.window_only_3_days', [], 'en')],
                ],
            ]);

        // Client booking in English
        $token = $this->client->createToken('flutter')->plainTextToken;
        $bookEn = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'lang' => 'en',
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B4'],
            ]);

        $bookEn->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => __('api.bookings.created', [], 'en'),
                'data' => [
                    'booking' => [
                        'trip_type_label' => 'One Way',
                        'status_label' => 'Confirmed',
                    ],
                ],
            ]);

        // Missing booking 404 in English
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/client/bookings/BRQ-NOTFOUND?lang=en')
            ->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => __('api.not_found', [], 'en'),
            ]);

        // Default (no lang) remains Arabic
        $citiesAr = $this->getJson('/api/v1/cities');
        $citiesAr->assertStatus(200)
            ->assertHeader('Content-Language', 'ar')
            ->assertJson([
                'success' => true,
                'message' => __('api.trips.cities_fetched', [], 'ar'),
            ]);
    }
}
