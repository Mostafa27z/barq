<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\City;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\User;
use App\Services\SeatLayoutService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingHoldTest extends TestCase
{
    use RefreshDatabase;

    private City $cairo;
    private City $alex;
    private City $mansoura;
    private Bus $bus;
    private BusRoute $outboundRoute;
    private BusRoute $returnRoute;
    private BusRoute $mansouraRoute;
    private User $client;
    private User $otherClient;
    private User $cs;
    private User $admin;
    private Trip $outboundTrip;
    private Trip $returnTrip;

    protected function setUp(): void
    {
        parent::setUp();

        $seatService = app(SeatLayoutService::class);

        $this->cairo = City::create(['name' => 'القاهرة', 'code' => 'CAI', 'is_active' => true, 'sort_order' => 1]);
        $this->alex = City::create(['name' => 'الإسكندرية', 'code' => 'ALX', 'is_active' => true, 'sort_order' => 2]);
        $this->mansoura = City::create(['name' => 'المنصورة', 'code' => 'MNS', 'is_active' => true, 'sort_order' => 3]);

        $this->bus = Bus::create([
            'name' => 'برق إكسبرس',
            'company_name' => 'برق للنقل الجماعي',
            'seat_class' => 'VIP',
            'plate_number' => 'ق أ ب 999',
            'total_seats' => 12,
            'columns_layout' => '2x2',
            'seats_list' => $seatService->generateSeats(12, '2x2'),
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

        $this->mansouraRoute = BusRoute::create([
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->mansoura->id,
            'distance_km' => 135,
            'duration_minutes' => 120,
            'one_way_price' => 150,
            'round_trip_discount' => 20,
            'is_active' => true,
        ]);

        $pass = Hash::make('password123');
        $this->client = User::factory()->create(['phone' => '01010000001', 'role' => User::ROLE_CLIENT, 'password' => $pass]);
        $this->otherClient = User::factory()->create(['phone' => '01010000002', 'role' => User::ROLE_CLIENT, 'password' => $pass]);
        $this->cs = User::factory()->create(['phone' => '01010000003', 'role' => User::ROLE_CUSTOMER_SERVICE, 'password' => $pass]);
        $this->admin = User::factory()->create(['phone' => '01010000004', 'role' => User::ROLE_ADMIN, 'password' => $pass]);

        $tomorrow = Carbon::today()->addDay();
        $dayAfter = Carbon::today()->addDays(2);

        $this->outboundTrip = Trip::create([
            'trip_code' => 'TRP-HOLD-OUT',
            'bus_route_id' => $this->outboundRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $tomorrow->toDateString(),
            'departure_at' => $tomorrow->copy()->setTime(14, 0),
            'arrival_at' => $tomorrow->copy()->setTime(17, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        $this->returnTrip = Trip::create([
            'trip_code' => 'TRP-HOLD-RET',
            'bus_route_id' => $this->returnRoute->id,
            'from_city_id' => $this->alex->id,
            'to_city_id' => $this->cairo->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $dayAfter->toDateString(),
            'departure_at' => $dayAfter->copy()->setTime(18, 0),
            'arrival_at' => $dayAfter->copy()->setTime(21, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_seat_lock_creates_pending_hold_and_conflict_returns_409_with_refreshed_seat_map(): void
    {
        $now = Carbon::today()->setTime(10, 0, 0);
        Carbon::setTestNow($now);

        $holdMinutes = (int) config('booking.hold_minutes');
        $token1 = $this->client->createToken('client1')->plainTextToken;
        $token2 = $this->otherClient->createToken('client2')->plainTextToken;

        $first = $this->withHeader('Authorization', "Bearer {$token1}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A1'],
            ]);

        $first->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.booking.status', Booking::STATUS_PENDING_CONFIRMATION)
            ->assertJsonPath('data.booking.expires_at', $now->copy()->addMinutes($holdMinutes)->toISOString());

        $this->app['auth']->forgetGuards();

        // Seat held by pending_confirmation booking shows as booked to other clients
        $seatsEndpoint = $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats");
        $seatsEndpoint->assertStatus(200)
            ->assertJsonPath('data.booked_seats', [['seat_no' => 'A1', 'status' => 'booked']])
            ->assertJsonPath('data.grid.0.left.0.status', 'booked');

        // Second client requesting A1 gets 409 SEAT_TAKEN with the identical seat map
        $conflict = $this->withHeader('Authorization', "Bearer {$token2}")
            ->postJson('/api/v1/client/bookings?lang=en', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A1'],
            ]);

        $conflict->assertStatus(409)
            ->assertJson([
                'success' => false,
                'data' => [
                    'code' => 'SEAT_TAKEN',
                    'leg' => 'outbound',
                    'unavailable_seats' => ['A1'],
                ],
            ]);

        $this->assertSame($seatsEndpoint->json('data.grid'), $conflict->json('data.seats.grid'));
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_multi_seat_request_with_one_taken_seat_is_atomic_and_writes_nothing(): void
    {
        $token1 = $this->client->createToken('c1')->plainTextToken;
        $token2 = $this->otherClient->createToken('c2')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token1}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A2'],
            ])
            ->assertStatus(201);

        $this->app['auth']->forgetGuards();

        $multi = $this->withHeader('Authorization', "Bearer {$token2}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A1', 'A2', 'A3'],
            ]);

        $multi->assertStatus(409)
            ->assertJsonPath('data.code', 'SEAT_TAKEN')
            ->assertJsonPath('data.unavailable_seats', ['A2'])
            ->assertJsonPath('data.seats.booked_seats', [['seat_no' => 'A2', 'status' => 'booked']]);

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_scheduled_command_expires_stale_holds_is_idempotent_and_ignores_confirmed(): void
    {
        $start = Carbon::today()->setTime(9, 0, 0);
        Carbon::setTestNow($start);

        $holdMinutes = (int) config('booking.hold_minutes');
        $clientToken = $this->client->createToken('c1')->plainTextToken;
        $csToken = $this->cs->createToken('cs')->plainTextToken;

        // Hold 1: will remain unconfirmed and expire
        $holdRes = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B1'],
            ])
            ->assertStatus(201);
        $holdRef = $holdRes->json('data.booking.booking_reference');

        // Hold 2: confirmed by CS (expires_at cleared -> must never expire)
        $confRes = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B2'],
            ])
            ->assertStatus(201);
        $confRef = $confRes->json('data.booking.booking_reference');

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$confRef}/confirm")
            ->assertStatus(200);

        // Advance time past hold_minutes
        Carbon::setTestNow($start->copy()->addMinutes($holdMinutes + 1));

        Artisan::call('bookings:expire-holds');

        $this->assertDatabaseHas('bookings', [
            'booking_reference' => $holdRef,
            'status' => Booking::STATUS_EXPIRED,
            'expires_at' => null,
        ]);
        $this->assertDatabaseHas('bookings', [
            'booking_reference' => $confRef,
            'status' => Booking::STATUS_CONFIRMED,
        ]);

        // B1 is free again, B2 stays booked
        $seatsAfter = $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats");
        $seatsAfter->assertJsonPath('data.booked_seats', [['seat_no' => 'B2', 'status' => 'booked']]);

        // Another client now books freed seat B1
        $this->app['auth']->forgetGuards();
        $otherToken = $this->otherClient->createToken('c2')->plainTextToken;
        $rebookRes = $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B1'],
            ])
            ->assertStatus(201);
        $newRef = $rebookRes->json('data.booking.booking_reference');

        // Running the command a second time immediately does not touch the already-expired booking or the new B1 hold
        Artisan::call('bookings:expire-holds');

        $this->assertDatabaseHas('bookings', [
            'booking_reference' => $newRef,
            'status' => Booking::STATUS_PENDING_CONFIRMATION,
        ]);
        $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats")
            ->assertJsonCount(2, 'data.booked_seats');
    }

    public function test_hold_expiry_is_capped_at_trip_departure_and_departed_holds_expire(): void
    {
        $now = Carbon::today()->setTime(12, 0, 0);
        Carbon::setTestNow($now);

        $holdMinutes = (int) config('booking.hold_minutes');
        $departureSoon = $now->copy()->addMinutes(max(1, intdiv($holdMinutes, 3)));

        $soonTrip = Trip::create([
            'trip_code' => 'TRP-SOON',
            'bus_route_id' => $this->outboundRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $now->toDateString(),
            'departure_at' => $departureSoon,
            'arrival_at' => $departureSoon->copy()->addHours(3),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        $token = $this->client->createToken('c1')->plainTextToken;
        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $soonTrip->id,
                'outbound_seats' => ['C1'],
            ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.booking.expires_at', $departureSoon->toISOString());

        $ref = $res->json('data.booking.booking_reference');

        // Even if expires_at were pushed later, once the trip has departed it cannot be confirmed and command expires it
        Booking::where('booking_reference', $ref)->update([
            'expires_at' => $departureSoon->copy()->addHours(2),
        ]);

        Carbon::setTestNow($departureSoon->copy()->addMinute());

        $this->app['auth']->forgetGuards();
        $csToken = $this->cs->createToken('cs')->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref}/confirm")
            ->assertStatus(422)
            ->assertJsonPath('data.code', 'TRIP_ALREADY_DEPARTED');

        Artisan::call('bookings:expire-holds');

        $this->assertDatabaseHas('bookings', [
            'booking_reference' => $ref,
            'status' => Booking::STATUS_EXPIRED,
        ]);
        $this->getJson("/api/v1/trips/{$soonTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', []);
    }

    public function test_customer_service_confirm_and_cancel_authorization_and_state_transitions(): void
    {
        $clientToken = $this->client->createToken('client')->plainTextToken;
        $res = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['C2'],
            ])
            ->assertStatus(201);

        $ref = $res->json('data.booking.booking_reference');
        $ticketIdBefore = $res->json('data.booking.tickets.0.id');

        // Client token cannot confirm (403)
        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref}/confirm")
            ->assertStatus(403);

        // Staff token without manage-bookings ability cannot confirm (403)
        $this->app['auth']->forgetGuards();
        $restrictedCsToken = $this->cs->createToken('readonly', ['view-only'])->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$restrictedCsToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref}/confirm")
            ->assertStatus(403);

        // Authorized CS confirms: seats stay locked (same ticket row), expires_at cleared
        $this->app['auth']->forgetGuards();
        $csToken = $this->cs->createToken('cs-desk')->plainTextToken;
        $confirmRes = $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref}/confirm");

        $confirmRes->assertStatus(200)
            ->assertJsonPath('data.booking.status', Booking::STATUS_CONFIRMED)
            ->assertJsonPath('data.booking.expires_at', null)
            ->assertJsonPath('data.booking.confirmed_by_id', $this->cs->id)
            ->assertJsonPath('data.booking.tickets.0.id', $ticketIdBefore);

        $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', [['seat_no' => 'C2', 'status' => 'booked']]);

        // Confirming again returns 422 with BOOKING_ALREADY_CONFIRMED
        $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref}/confirm")
            ->assertStatus(422)
            ->assertJsonPath('data.code', 'BOOKING_ALREADY_CONFIRMED');

        // Staff cancel releases seats immediately
        $cancelRes = $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref}/cancel");

        $cancelRes->assertStatus(200)
            ->assertJsonPath('data.booking.status', Booking::STATUS_CANCELLED);

        $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', []);

        // Confirming a cancelled booking returns 422 with BOOKING_ALREADY_CANCELLED
        $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref}/confirm")
            ->assertStatus(422)
            ->assertJsonPath('data.code', 'BOOKING_ALREADY_CANCELLED');
    }

    public function test_client_can_cancel_before_and_after_confirmation_and_duplicate_cancel_returns_422(): void
    {
        $clientToken = $this->client->createToken('client')->plainTextToken;
        $csToken = $this->cs->createToken('cs')->plainTextToken;

        // 1. Cancel while pending_confirmation
        $b1 = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A4'],
            ])
            ->assertStatus(201);
        $ref1 = $b1->json('data.booking.booking_reference');

        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson("/api/v1/client/bookings/{$ref1}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.booking.status', Booking::STATUS_CANCELLED);

        // Cancelling again returns 422 with BOOKING_ALREADY_CANCELLED
        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson("/api/v1/client/bookings/{$ref1}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('data.code', 'BOOKING_ALREADY_CANCELLED');

        // 2. Cancel after CS confirmation
        $b2 = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['A4'],
            ])
            ->assertStatus(201);
        $ref2 = $b2->json('data.booking.booking_reference');

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$ref2}/confirm")
            ->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson("/api/v1/client/bookings/{$ref2}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.booking.status', Booking::STATUS_CANCELLED);

        $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', []);
    }

    public function test_round_trip_atomicity_and_outbound_vs_return_leg_cancellation(): void
    {
        $clientToken = $this->client->createToken('client')->plainTextToken;
        $otherToken = $this->otherClient->createToken('other')->plainTextToken;
        $csToken = $this->cs->createToken('cs')->plainTextToken;

        // Pre-book seat C1 on returnTrip to prove round-trip rollback if return leg fails
        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $this->returnTrip->id,
                'outbound_seats' => ['C1'],
            ])
            ->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $failedRound = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'round_trip',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B3'],
                'return_trip_id' => $this->returnTrip->id,
                'return_seats' => ['C1'],
            ]);

        $failedRound->assertStatus(409)
            ->assertJsonPath('data.code', 'SEAT_TAKEN')
            ->assertJsonPath('data.leg', 'return')
            ->assertJsonPath('data.seats.trip_id', $this->returnTrip->id);

        // Outbound seat B3 was NOT locked
        $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', []);

        // Valid round trip#1: cancel return leg only -> outbound remains confirmed & locked
        $rt1 = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'round_trip',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B3'],
                'return_trip_id' => $this->returnTrip->id,
                'return_seats' => ['C2'],
            ])
            ->assertStatus(201);
        $rt1Ref = $rt1->json('data.booking.booking_reference');

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$rt1Ref}/confirm")
            ->assertStatus(200);

        $this->withHeader('Authorization', "Bearer {$csToken}")
            ->postJson("/api/v1/customer-service/bookings/{$rt1Ref}/cancel", ['leg' => 'return'])
            ->assertStatus(200)
            ->assertJsonPath('data.booking.status', Booking::STATUS_CONFIRMED)
            ->assertJsonPath('data.booking.trip_type', Booking::TYPE_ONE_WAY);

        // Return seat C2 freed, outbound seat B3 still locked
        $this->getJson("/api/v1/trips/{$this->returnTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', [['seat_no' => 'C1', 'status' => 'booked']]);
        $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', [['seat_no' => 'B3', 'status' => 'booked']]);

        // Valid round trip#2: cancel outbound/whole booking -> releases both legs
        $this->app['auth']->forgetGuards();
        $rt2 = $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'round_trip',
                'outbound_trip_id' => $this->outboundTrip->id,
                'outbound_seats' => ['B4'],
                'return_trip_id' => $this->returnTrip->id,
                'return_seats' => ['C3'],
            ])
            ->assertStatus(201);
        $rt2Ref = $rt2->json('data.booking.booking_reference');

        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson("/api/v1/client/bookings/{$rt2Ref}/cancel", ['leg' => 'outbound'])
            ->assertStatus(200)
            ->assertJsonPath('data.booking.status', Booking::STATUS_CANCELLED);

        $this->getJson("/api/v1/trips/{$this->outboundTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', [['seat_no' => 'B3', 'status' => 'booked']]);
        $this->getJson("/api/v1/trips/{$this->returnTrip->id}/seats")
            ->assertJsonPath('data.booked_seats', [['seat_no' => 'C1', 'status' => 'booked']]);
    }

    public function test_route_aware_booking_dates_search_tabs_and_form_request_validation(): void
    {
        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();
        $day2 = $today->copy()->addDays(2);
        $day4 = $today->copy()->addDays(4);

        // Add trips on Today and Day+2 for Cairo -> Alex, plus an out-of-window Day+4 trip
        Trip::create([
            'trip_code' => 'TRP-TODAY',
            'bus_route_id' => $this->outboundRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $today->toDateString(),
            'departure_at' => now()->copy()->addHours(2),
            'arrival_at' => now()->copy()->addHours(5),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        Trip::create([
            'trip_code' => 'TRP-DAY2-A',
            'bus_route_id' => $this->outboundRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $day2->toDateString(),
            'departure_at' => $day2->copy()->setTime(10, 0),
            'arrival_at' => $day2->copy()->setTime(13, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        Trip::create([
            'trip_code' => 'TRP-DAY2-B',
            'bus_route_id' => $this->outboundRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $day2->toDateString(),
            'departure_at' => $day2->copy()->setTime(16, 0),
            'arrival_at' => $day2->copy()->setTime(19, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        Trip::create([
            'trip_code' => 'TRP-DAY4-OUTSIDE',
            'bus_route_id' => $this->outboundRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->alex->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $day4->toDateString(),
            'departure_at' => $day4->copy()->setTime(10, 0),
            'arrival_at' => $day4->copy()->setTime(13, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // Cairo -> Mansoura only runs tomorrow
        Trip::create([
            'trip_code' => 'TRP-MNS-TOMORROW',
            'bus_route_id' => $this->mansouraRoute->id,
            'from_city_id' => $this->cairo->id,
            'to_city_id' => $this->mansoura->id,
            'bus_id' => $this->bus->id,
            'departure_date' => $tomorrow->toDateString(),
            'departure_at' => $tomorrow->copy()->setTime(11, 0),
            'arrival_at' => $tomorrow->copy()->setTime(13, 0),
            'price' => 150,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // 1. Route with trips on all 3 days (Day+4 excluded)
        $caiAlxDates = $this->getJson("/api/v1/booking-dates?from_city_id={$this->cairo->id}&to_city_id={$this->alex->id}");
        $caiAlxDates->assertStatus(200)
            ->assertJsonCount(3, 'data.dates')
            ->assertJsonPath('data.dates.0.trips_count', 1)
            ->assertJsonPath('data.dates.1.trips_count', 1)
            ->assertJsonPath('data.dates.2.trips_count', 2);

        // 2. Route that only runs tomorrow -> 1 entry dated tomorrow
        $caiMnsDates = $this->getJson("/api/v1/booking-dates?from_city_id={$this->cairo->id}&to_city_id={$this->mansoura->id}");
        $caiMnsDates->assertStatus(200)
            ->assertJsonCount(1, 'data.dates')
            ->assertJsonPath('data.dates.0.date', $tomorrow->toDateString())
            ->assertJsonPath('data.dates.0.trips_count', 1);

        // 3. Search presence flags: one-way, round-trip with both legs, round-trip with empty return leg
        $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->mansoura->id}&date={$tomorrow->toDateString()}")
            ->assertStatus(200)
            ->assertJsonPath('data.has_outbound', true)
            ->assertJsonPath('data.has_return', false)
            ->assertJsonCount(0, 'data.return_trips');

        $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->alex->id}&date={$tomorrow->toDateString()}&trip_type=round_trip&return_date={$day2->toDateString()}")
            ->assertStatus(200)
            ->assertJsonPath('data.has_outbound', true)
            ->assertJsonPath('data.has_return', true);

        $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->mansoura->id}&date={$tomorrow->toDateString()}&trip_type=round_trip&return_date={$day2->toDateString()}")
            ->assertStatus(200)
            ->assertJsonPath('data.has_outbound', true)
            ->assertJsonPath('data.has_return', false);

        // 4. FormRequest validation: same origin & destination rejected; round_trip without return_date rejected
        $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->cairo->id}&date={$tomorrow->toDateString()}")
            ->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['to_city_id']);

        $this->getJson("/api/v1/trips/search?from_city_id={$this->cairo->id}&to_city_id={$this->alex->id}&date={$tomorrow->toDateString()}&trip_type=round_trip")
            ->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['return_date']);
    }
}
