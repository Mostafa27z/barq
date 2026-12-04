<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\City;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripStop;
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
            'company_name' => 'برق للنقل الجماعي',
            'seat_class' => 'VIP',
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

    public function test_ticket_model_fields_and_client_tickets_endpoint(): void
    {
        $token = $this->client->createToken('flutter')->plainTextToken;

        $bookingRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'lang' => 'en',
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['C3'],
            ]);

        $bookingRes->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'booking' => [
                        'tickets' => [
                            [
                                'company_name',
                                'seat_class',
                                'seat_number',
                                'from_code',
                                'from_city',
                                'to_code',
                                'to_city',
                                'departure_time',
                                'arrival_time',
                                'departure_date',
                                'arrival_date',
                                'duration',
                            ],
                        ],
                    ],
                ],
            ])
            ->assertJson([
                'data' => [
                    'booking' => [
                        'tickets' => [
                            [
                                'company_name' => 'برق للنقل الجماعي',
                                'seat_class' => 'VIP',
                                'seat_number' => 'C3',
                                'from_code' => 'CAI',
                                'from_city' => 'القاهرة',
                                'to_code' => 'ALX',
                                'to_city' => 'الإسكندرية',
                                'duration' => '3 hrs',
                            ],
                        ],
                    ],
                ],
            ]);

        $ticketsRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/client/tickets?lang=en');

        $ticketsRes->assertStatus(200)
            ->assertJsonCount(1, 'data.tickets')
            ->assertJson([
                'success' => true,
                'message' => __('api.bookings.tickets_fetched', [], 'en'),
                'data' => [
                    'tickets' => [
                        [
                            'company_name' => 'برق للنقل الجماعي',
                            'seat_class' => 'VIP',
                            'seat_number' => 'C3',
                            'from_code' => 'CAI',
                            'to_code' => 'ALX',
                        ],
                    ],
                ],
            ]);
    }

    public function test_trip_stops_and_supervisor_stop_progression(): void
    {
        $stop1 = TripStop::create([
            'trip_id' => $this->outboundTrip->id,
            'order_number' => 1,
            'title' => '1 - محطة رمسيس',
            'scheduled_at' => $this->outboundTrip->departure_at,
            'image_url' => 'https://example.com/stops/ramses.jpg',
            'is_next_stop' => true,
            'is_expanded_by_default' => true,
            'theme_variant' => TripStop::THEME_TEAL,
        ]);

        $stop2 = TripStop::create([
            'trip_id' => $this->outboundTrip->id,
            'order_number' => 2,
            'title' => '2 - بوابة الإسكندرية',
            'scheduled_at' => $this->outboundTrip->departure_at->copy()->addMinutes(45),
            'is_next_stop' => false,
            'is_expanded_by_default' => false,
            'theme_variant' => TripStop::THEME_TEAL,
        ]);

        $stop3 = TripStop::create([
            'trip_id' => $this->outboundTrip->id,
            'order_number' => 3,
            'title' => '3 - محطة محرم بك',
            'scheduled_at' => $this->outboundTrip->arrival_at,
            'is_next_stop' => false,
            'is_expanded_by_default' => false,
            'theme_variant' => TripStop::THEME_ROSE,
        ]);

        // Client books specifying stop2 as boarding stop
        $clientToken = $this->client->createToken('client')->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['D1', 'D2'],
                'outbound_stop_id' => $stop2->id,
            ])
            ->assertStatus(201);

        // Public trip stops endpoint reflects riders_count and StopItemModel fields
        $publicStops = $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/stops?lang=en");
        $publicStops->assertStatus(200)
            ->assertJsonCount(3, 'data.stops')
            ->assertJson([
                'success' => true,
                'data' => [
                    'stops' => [
                        [
                            'id' => (string) $stop1->id,
                            'order_number' => 1,
                            'title' => '1 - محطة رمسيس',
                            'riders_count' => 0,
                            'has_no_riders' => true,
                            'has_image' => true,
                            'is_next_stop' => true,
                            'is_expanded_by_default' => true,
                            'theme_variant' => 'teal',
                        ],
                        [
                            'id' => (string) $stop2->id,
                            'order_number' => 2,
                            'riders_count' => 2,
                            'has_no_riders' => false,
                            'has_image' => false,
                            'is_next_stop' => false,
                            'theme_variant' => 'teal',
                        ],
                        [
                            'id' => (string) $stop3->id,
                            'order_number' => 3,
                            'riders_count' => 0,
                            'theme_variant' => 'rose',
                        ],
                    ],
                ],
            ]);

        $this->app['auth']->forgetGuards();

        // Other supervisor cannot update stops (403)
        $otherSupToken = $this->otherSupervisor->createToken('other')->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$otherSupToken}")
            ->patchJson("/api/v1/supervisor/trips/{$this->outboundTrip->id}/stops/{$stop1->id}/arrive?lang=en")
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        // Assigned supervisor views stops and marks stop1 arrived -> advances is_next_stop to stop2
        $supToken = $this->supervisor->createToken('sup')->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$supToken}")
            ->getJson("/api/v1/supervisor/trips/{$this->outboundTrip->id}/stops?lang=en")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data.stops');

        $arriveRes = $this->withHeader('Authorization', "Bearer {$supToken}")
            ->patchJson("/api/v1/supervisor/trips/{$this->outboundTrip->id}/stops/{$stop1->id}/arrive?lang=en");

        $arriveRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => __('api.supervisor.stop_arrived', [], 'en'),
                'data' => [
                    'stops' => [
                        ['id' => (string) $stop1->id, 'is_next_stop' => false],
                        ['id' => (string) $stop2->id, 'is_next_stop' => true],
                        ['id' => (string) $stop3->id, 'is_next_stop' => false],
                    ],
                ],
            ]);

        // Supervisor can explicitly mark stop3 as next stop
        $nextRes = $this->withHeader('Authorization', "Bearer {$supToken}")
            ->patchJson("/api/v1/supervisor/trips/{$this->outboundTrip->id}/stops/{$stop3->id}/next?lang=en");

        $nextRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => __('api.supervisor.next_stop_updated', [], 'en'),
                'data' => [
                    'stops' => [
                        ['id' => (string) $stop1->id, 'is_next_stop' => false],
                        ['id' => (string) $stop2->id, 'is_next_stop' => false],
                        ['id' => (string) $stop3->id, 'is_next_stop' => true],
                    ],
                ],
            ]);
    }
}
