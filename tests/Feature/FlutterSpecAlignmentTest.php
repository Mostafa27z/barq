<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\City;
use App\Models\Trip;
use App\Models\TripStop;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\SeatLayoutService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlutterSpecAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_alias_booking_routes_nested_ticket_trip_and_ad_fields(): void
    {
        $cairo = City::create(['name' => 'Cairo', 'code' => 'CAI', 'station_name' => 'Ramses', 'is_active' => true]);
        $alex = City::create(['name' => 'Alexandria', 'code' => 'ALX', 'station_name' => 'Moharam Bek', 'is_active' => true]);

        $bus = Bus::create([
            'name' => 'Barq VIP',
            'company_name' => 'Barq Transport',
            'seat_class' => 'VIP',
            'plate_number' => 'ABC-123',
            'total_seats' => 12,
            'columns_layout' => '2x2',
            'seats_list' => app(SeatLayoutService::class)->generateSeats(12, '2x2'),
            'is_active' => true,
        ]);

        $route = BusRoute::create([
            'from_city_id' => $cairo->id,
            'to_city_id' => $alex->id,
            'distance_km' => 220,
            'duration_minutes' => 180,
            'one_way_price' => 200,
            'round_trip_discount' => 30,
            'is_active' => true,
        ]);

        $tomorrow = Carbon::today()->addDay();
        $trip = Trip::create([
            'trip_code' => 'TRP-SPEC-1',
            'bus_route_id' => $route->id,
            'from_city_id' => $cairo->id,
            'to_city_id' => $alex->id,
            'bus_id' => $bus->id,
            'departure_date' => $tomorrow->toDateString(),
            'departure_at' => $tomorrow->copy()->setTime(10, 0),
            'arrival_at' => $tomorrow->copy()->setTime(13, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $token = $client->createToken('flutter')->plainTextToken;

        // Alias POST /api/bookings/create works
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/bookings/create', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $trip->id,
                'outbound_seats' => ['A1'],
            ])
            ->assertStatus(201);

        // Alias GET /api/bookings?status=ongoing returns nested trip & status
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/bookings?status=ongoing&lang=en')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.tickets')
            ->assertJsonPath('data.tickets.0.status', 'ongoing')
            ->assertJsonPath('data.tickets.0.trip.trip_code', 'TRP-SPEC-1')
            ->assertJsonPath('data.tickets.0.trip.bus.company_name', 'Barq Transport');

        // Ads include author and date
        Ad::create([
            'title' => 'Summer Offer',
            'description' => 'Enjoy 20% off',
            'image_url' => 'https://example.com/ad.jpg',
            'duration_seconds' => 5,
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/ads?lang=en')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'ads' => [
                        ['id', 'title', 'description', 'author', 'date', 'image_url', 'duration_seconds'],
                    ],
                ],
            ]);

        // Routes and help-center endpoints
        $this->getJson('/api/v1/routes?search=Alex')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.routes')
            ->assertJsonPath('data.routes.0.code', 'CAI-ALX');

        $this->getJson('/api/v1/help-center?lang=en')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['support_phone', 'whatsapp', 'faqs']]);
    }

    public function test_driver_trips_live_location_stop_skip_and_notifications(): void
    {
        $cairo = City::create(['name' => 'Cairo', 'code' => 'CAI', 'station_name' => 'Ramses', 'is_active' => true]);
        $alex = City::create(['name' => 'Alexandria', 'code' => 'ALX', 'station_name' => 'Moharam Bek', 'is_active' => true]);

        $bus = Bus::create([
            'name' => 'Barq Bus',
            'plate_number' => 'XYZ-777',
            'total_seats' => 12,
            'columns_layout' => '2x2',
            'seats_list' => app(SeatLayoutService::class)->generateSeats(12, '2x2'),
            'is_active' => true,
        ]);

        $route = BusRoute::create([
            'from_city_id' => $cairo->id,
            'to_city_id' => $alex->id,
            'distance_km' => 220,
            'duration_minutes' => 180,
            'one_way_price' => 200,
            'round_trip_discount' => 20,
            'is_active' => true,
        ]);

        $driver = User::factory()->create(['role' => User::ROLE_DRIVER]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);

        $tomorrow = Carbon::today()->addDay();
        $trip = Trip::create([
            'trip_code' => 'TRP-DRV-1',
            'boarding_code' => '123',
            'bus_route_id' => $route->id,
            'from_city_id' => $cairo->id,
            'to_city_id' => $alex->id,
            'bus_id' => $bus->id,
            'driver_id' => $driver->id,
            'departure_date' => $tomorrow->toDateString(),
            'departure_at' => $tomorrow->copy()->setTime(10, 0),
            'arrival_at' => $tomorrow->copy()->setTime(13, 0),
            'price' => 200,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        $stop1 = TripStop::create([
            'trip_id' => $trip->id,
            'order_number' => 1,
            'title' => 'Ramses',
            'scheduled_at' => $trip->departure_at,
            'is_next_stop' => true,
            'theme_variant' => TripStop::THEME_TEAL,
        ]);

        $stop2 = TripStop::create([
            'trip_id' => $trip->id,
            'order_number' => 2,
            'title' => 'Empty Stop',
            'scheduled_at' => $trip->departure_at->copy()->addMinutes(40),
            'is_next_stop' => false,
            'theme_variant' => TripStop::THEME_TEAL,
        ]);

        $clientToken = $client->createToken('client')->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->postJson('/api/v1/client/bookings', [
                'trip_type' => 'one_way',
                'outbound_trip_id' => $trip->id,
                'outbound_seats' => ['A1'],
                'outbound_stop_id' => $stop1->id,
            ])
            ->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $driverToken = $driver->createToken('driver')->plainTextToken;

        // Driver trips & details (both /api/v1/driver/trips and /api/trips)
        $this->withHeader('Authorization', "Bearer {$driverToken}")
            ->getJson('/api/trips?lang=en')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.trips')
            ->assertJsonPath('data.trips.0.total_riders', 1)
            ->assertJsonPath('data.trips.0.total_steps', 2);

        $this->withHeader('Authorization', "Bearer {$driverToken}")
            ->getJson("/api/trips/details?trip_id={$trip->id}&lang=en")
            ->assertStatus(200)
            ->assertJsonPath('data.boarding_code', '123')
            ->assertJsonPath('data.riders_count', 1)
            ->assertJsonCount(2, 'data.stops');

        // Cannot skip stop1 because it has 1 rider
        $this->withHeader('Authorization', "Bearer {$driverToken}")
            ->patchJson("/api/v1/trips/{$trip->id}/stops/{$stop1->id}", ['action' => 'skip'])
            ->assertStatus(422);

        // Can skip stop2 because it has 0 riders
        $this->withHeader('Authorization', "Bearer {$driverToken}")
            ->patchJson("/api/v1/trips/{$trip->id}/stops/{$stop2->id}", ['action' => 'skip'])
            ->assertStatus(200)
            ->assertJsonPath('data.skipped', true);

        // Update trip status & live GPS location
        $this->withHeader('Authorization', "Bearer {$driverToken}")
            ->patchJson("/api/v1/trips/{$trip->id}/status", ['status' => 'departed'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'departed');

        $this->withHeader('Authorization', "Bearer {$driverToken}")
            ->postJson("/api/v1/trips/{$trip->id}/location", [
                'latitude' => 30.0444,
                'longitude' => 31.2357,
                'bearing' => 120.5,
                'speed' => 75.0,
            ])
            ->assertStatus(200);

        $this->getJson("/api/v1/trips/{$trip->id}/location")
            ->assertStatus(200)
            ->assertJsonPath('data.latitude', 30.0444)
            ->assertJsonPath('data.longitude', 31.2357);

        // Notifications
        $n1 = UserNotification::create([
            'user_id' => $client->id,
            'title' => 'Bus arriving',
            'body' => 'Your bus is near.',
            'is_read' => false,
        ]);
        UserNotification::create([
            'user_id' => $client->id,
            'title' => 'Booking received',
            'body' => 'Hold active.',
            'is_read' => false,
        ]);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->getJson('/api/v1/notifications')
            ->assertStatus(200)
            ->assertJsonPath('data.unread_count', 2)
            ->assertJsonCount(2, 'data.notifications');

        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->patchJson("/api/v1/notifications/{$n1->id}/read")
            ->assertStatus(200)
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('data.unread_count', 1);

        $this->withHeader('Authorization', "Bearer {$clientToken}")
            ->patchJson('/api/v1/notifications/read-all')
            ->assertStatus(200)
            ->assertJsonPath('data.unread_count', 0);
    }
}
