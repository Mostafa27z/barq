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
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class GenerateUpcomingTripsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_generates_trips_stops_and_tickets_for_next_14_days_idempotently(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(8, 0, 0));

        $cairo = City::create(['name' => 'القاهرة', 'code' => 'CAI', 'station_name' => 'رمسيس', 'is_active' => true]);
        $alex = City::create(['name' => 'الإسكندرية', 'code' => 'ALX', 'station_name' => 'محرم بك', 'is_active' => true]);

        $bus = Bus::create([
            'name' => 'برق VIP',
            'company_name' => 'برق للنقل الجماعي',
            'seat_class' => 'VIP',
            'plate_number' => 'س ج 111',
            'total_seats' => 12,
            'columns_layout' => '2x2',
            'seats_list' => app(SeatLayoutService::class)->generateSeats(12, '2x2'),
            'is_active' => true,
        ]);

        BusRoute::create([
            'from_city_id' => $cairo->id,
            'to_city_id' => $alex->id,
            'distance_km' => 220,
            'duration_minutes' => 180,
            'one_way_price' => 220,
            'round_trip_discount' => 40,
            'is_active' => true,
        ]);

        User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);
        User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        $exitCode = Artisan::call('trips:generate-upcoming', [
            '--days' => 14,
            '--tickets' => 2,
            '--times' => '09:00,21:00',
        ]);

        $this->assertSame(0, $exitCode);
        // 14 days * 1 route * 2 times = 28 trips; 2 stops per trip = 56 stops; 2 tickets per trip = 56 tickets
        $this->assertSame(28, Trip::count());
        $this->assertSame(56, Ticket::count());

        // Running again with same options creates no duplicates
        Artisan::call('trips:generate-upcoming', [
            '--days' => 14,
            '--tickets' => 2,
            '--times' => '09:00,21:00',
        ]);

        $this->assertSame(28, Trip::count());
        $this->assertSame(56, Ticket::count());
    }
}
