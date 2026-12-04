<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\City;
use App\Models\Trip;
use App\Models\TripStop;
use App\Models\User;
use App\Services\BookingService;
use App\Services\SeatLayoutService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seatService = app(SeatLayoutService::class);
        $bookingService = app(BookingService::class);

        // 1. Seed Staff & Client Users across all 5 roles
        $password = Hash::make('password123');

        $admin = User::create([
            'name' => 'أحمد محمود (المدير)',
            'phone' => '01000000001',
            'email' => 'admin@barq.eg',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => $password,
        ]);

        $cs = User::create([
            'name' => 'سارة خالد (خدمة العملاء)',
            'phone' => '01000000002',
            'email' => 'cs@barq.eg',
            'role' => User::ROLE_CUSTOMER_SERVICE,
            'is_active' => true,
            'password' => $password,
        ]);

        $driver1 = User::create([
            'name' => 'عماد حسن (سواق)',
            'phone' => '01000000003',
            'email' => 'driver1@barq.eg',
            'role' => User::ROLE_DRIVER,
            'is_active' => true,
            'password' => $password,
        ]);

        $driver2 = User::create([
            'name' => 'طارق نبيل (سواق)',
            'phone' => '01000000004',
            'email' => 'driver2@barq.eg',
            'role' => User::ROLE_DRIVER,
            'is_active' => true,
            'password' => $password,
        ]);

        $supervisor1 = User::create([
            'name' => 'كريم عادل (مشرف رحلة)',
            'phone' => '01000000005',
            'email' => 'supervisor1@barq.eg',
            'role' => User::ROLE_SUPERVISOR,
            'is_active' => true,
            'password' => $password,
        ]);

        $supervisor2 = User::create([
            'name' => 'مصطفى سامي (مشرف رحلة)',
            'phone' => '01000000006',
            'email' => 'supervisor2@barq.eg',
            'role' => User::ROLE_SUPERVISOR,
            'is_active' => true,
            'password' => $password,
        ]);

        $client1 = User::create([
            'name' => 'يوسف إبراهيم',
            'phone' => '01000000007',
            'email' => 'client1@barq.eg',
            'role' => User::ROLE_CLIENT,
            'is_active' => true,
            'password' => $password,
        ]);

        $client2 = User::create([
            'name' => 'مريم علي',
            'phone' => '01000000008',
            'email' => 'client2@barq.eg',
            'role' => User::ROLE_CLIENT,
            'is_active' => true,
            'password' => $password,
        ]);

        // 2. Seed Egyptian Cities
        $citiesData = [
            ['name' => 'القاهرة', 'code' => 'CAI', 'station_name' => 'محطة رمسيس - الترجمان', 'sort_order' => 1],
            ['name' => 'الإسكندرية', 'code' => 'ALX', 'station_name' => 'محطة محرم بك', 'sort_order' => 2],
            ['name' => 'المنصورة', 'code' => 'MNS', 'station_name' => 'موقف المنصورة الدولي', 'sort_order' => 3],
            ['name' => 'الغردقة', 'code' => 'HRG', 'station_name' => 'محطة الدهار المركزية', 'sort_order' => 4],
            ['name' => 'أسيوط', 'code' => 'ASY', 'station_name' => 'موقف أسيوط العمومي', 'sort_order' => 5],
            ['name' => 'شرم الشيخ', 'code' => 'SSH', 'station_name' => 'محطة الرويسات', 'sort_order' => 6],
        ];

        $cities = [];
        foreach ($citiesData as $c) {
            $cities[$c['code']] = City::create([...$c, 'is_active' => true]);
        }

        // 3. Seed Fleet Buses
        $busVip = Bus::create([
            'name' => 'برق الملكي VIP',
            'company_name' => 'برق للنقل الجماعي',
            'seat_class' => 'VIP',
            'plate_number' => 'ق أ ب 1024',
            'total_seats' => 30,
            'columns_layout' => '2x1',
            'seats_list' => $seatService->generateSeats(30, '2x1'),
            'is_active' => true,
        ]);

        $busComfort1 = Bus::create([
            'name' => 'برق إكسبرس بلس 1',
            'company_name' => 'برق للنقل الجماعي',
            'seat_class' => 'Business',
            'plate_number' => 'س م ر 4581',
            'total_seats' => 40,
            'columns_layout' => '2x2',
            'seats_list' => $seatService->generateSeats(40, '2x2'),
            'is_active' => true,
        ]);

        $busComfort2 = Bus::create([
            'name' => 'برق إكسبرس بلس 2',
            'company_name' => 'برق للنقل الجماعي',
            'seat_class' => 'Business',
            'plate_number' => 'ط ن و 7730',
            'total_seats' => 40,
            'columns_layout' => '2x2',
            'seats_list' => $seatService->generateSeats(40, '2x2'),
            'is_active' => true,
        ]);

        $busStandard = Bus::create([
            'name' => 'برق الدلتا المكيف',
            'company_name' => 'برق للنقل الجماعي',
            'seat_class' => 'Standard',
            'plate_number' => 'د هـ ل 2290',
            'total_seats' => 44,
            'columns_layout' => '2x2',
            'seats_list' => $seatService->generateSeats(44, '2x2'),
            'is_active' => true,
        ]);

        // 4. Seed Bidirectional Routes
        $routePairs = [
            ['CAI', 'ALX', 220, 180, 220, 40],
            ['ALX', 'CAI', 220, 180, 220, 40],
            ['CAI', 'MNS', 135, 135, 150, 25],
            ['MNS', 'CAI', 135, 135, 150, 25],
            ['CAI', 'HRG', 460, 360, 480, 80],
            ['HRG', 'CAI', 460, 360, 480, 80],
            ['CAI', 'ASY', 380, 300, 360, 60],
            ['ASY', 'CAI', 380, 300, 360, 60],
            ['CAI', 'SSH', 510, 420, 540, 90],
            ['SSH', 'CAI', 510, 420, 540, 90],
        ];

        $routes = [];
        foreach ($routePairs as [$from, $to, $km, $mins, $price, $discount]) {
            $routes["{$from}_{$to}"] = BusRoute::create([
                'from_city_id' => $cities[$from]->id,
                'to_city_id' => $cities[$to]->id,
                'distance_km' => $km,
                'duration_minutes' => $mins,
                'one_way_price' => $price,
                'round_trip_discount' => $discount,
                'is_active' => true,
            ]);
        }

        // 5. Seed Trips across Today, Tomorrow, and Day+2
        $today = Carbon::today();
        $todaySlot = now()->copy()->addMinutes(90);
        if (! $todaySlot->isSameDay($today)) {
            $todaySlot = $today->copy()->setTime(23, 50);
        }
        $todayMorning = $todaySlot->format('H:i');

        $caiAlxTrips = [];
        $alxCaiTrips = [];
        $allSeededTrips = [];

        for ($dayOffset = 0; $dayOffset <= 2; $dayOffset++) {
            $date = $today->copy()->addDays($dayOffset);
            $times = $dayOffset === 0 ? [$todayMorning] : ['09:00', '15:30', '21:00'];

            foreach ($times as $idx => $timeStr) {
                // CAI -> ALX
                $dep1 = Carbon::parse($date->toDateString() . ' ' . $timeStr);
                $r1 = $routes['CAI_ALX'];
                $t1 = Trip::create([
                    'trip_code' => 'TRP-' . $date->format('Ymd') . '-CA' . ($idx + 1),
                    'bus_route_id' => $r1->id,
                    'from_city_id' => $r1->from_city_id,
                    'to_city_id' => $r1->to_city_id,
                    'bus_id' => $idx % 2 === 0 ? $busVip->id : $busComfort1->id,
                    'driver_id' => $driver1->id,
                    'supervisor_id' => $supervisor1->id,
                    'departure_date' => $date->toDateString(),
                    'departure_at' => $dep1,
                    'arrival_at' => $dep1->copy()->addMinutes($r1->duration_minutes),
                    'price' => $idx % 2 === 0 ? $r1->one_way_price + 40 : $r1->one_way_price,
                    'status' => Trip::STATUS_SCHEDULED,
                ]);
                $caiAlxTrips[] = $t1;
                $allSeededTrips[] = [$t1, $r1];

                // ALX -> CAI
                $dep2 = Carbon::parse($date->toDateString() . ' ' . $timeStr)->addMinutes(30);
                if ($dayOffset === 0 && ! $dep2->isSameDay($today)) {
                    $dep2 = $today->copy()->setTime(23, 55);
                }
                $r2 = $routes['ALX_CAI'];
                $t2 = Trip::create([
                    'trip_code' => 'TRP-' . $date->format('Ymd') . '-AC' . ($idx + 1),
                    'bus_route_id' => $r2->id,
                    'from_city_id' => $r2->from_city_id,
                    'to_city_id' => $r2->to_city_id,
                    'bus_id' => $idx % 2 === 0 ? $busComfort2->id : $busVip->id,
                    'driver_id' => $driver2->id,
                    'supervisor_id' => $supervisor2->id,
                    'departure_date' => $date->toDateString(),
                    'departure_at' => $dep2,
                    'arrival_at' => $dep2->copy()->addMinutes($r2->duration_minutes),
                    'price' => $r2->one_way_price,
                    'status' => Trip::STATUS_SCHEDULED,
                ]);
                $alxCaiTrips[] = $t2;
                $allSeededTrips[] = [$t2, $r2];
            }

            // Extra routes for Tomorrow & Day+2 (and today if time allows)
            $extraSpecs = [
                ['CAI_MNS', $busStandard, $driver1, $supervisor1, $dayOffset === 0 ? $todayMorning : '10:00'],
                ['MNS_CAI', $busStandard, $driver2, $supervisor2, $dayOffset === 0 ? $todayMorning : '16:00'],
                ['CAI_HRG', $busVip, $driver1, $supervisor1, $dayOffset === 0 ? $todayMorning : '22:00'],
                ['HRG_CAI', $busVip, $driver2, $supervisor2, $dayOffset === 0 ? $todayMorning : '22:30'],
            ];

            foreach ($extraSpecs as $eIdx => [$key, $bus, $drv, $sup, $timeStr]) {
                $route = $routes[$key];
                $dep = Carbon::parse($date->toDateString() . ' ' . $timeStr);
                $extraTrip = Trip::create([
                    'trip_code' => 'TRP-' . $date->format('Ymd') . '-' . strtoupper(Str::random(4)),
                    'bus_route_id' => $route->id,
                    'from_city_id' => $route->from_city_id,
                    'to_city_id' => $route->to_city_id,
                    'bus_id' => $bus->id,
                    'driver_id' => $drv->id,
                    'supervisor_id' => $sup->id,
                    'departure_date' => $date->toDateString(),
                    'departure_at' => $dep,
                    'arrival_at' => $dep->copy()->addMinutes($route->duration_minutes),
                    'price' => $route->one_way_price,
                    'status' => Trip::STATUS_SCHEDULED,
                ]);
                $allSeededTrips[] = [$extraTrip, $route];
            }
        }

        // Seed stops for each trip before creating sample bookings
        foreach ($allSeededTrips as [$tripItem, $tripRoute]) {
            $fromStation = $tripRoute->fromCity?->station_name ?? 'محطة القيام';
            $toStation = $tripRoute->toCity?->station_name ?? 'محطة الوصول';

            TripStop::create([
                'trip_id' => $tripItem->id,
                'order_number' => 1,
                'title' => "1 - {$fromStation}",
                'scheduled_at' => $tripItem->departure_at,
                'is_next_stop' => true,
                'is_expanded_by_default' => true,
                'theme_variant' => TripStop::THEME_TEAL,
            ]);

            TripStop::create([
                'trip_id' => $tripItem->id,
                'order_number' => 2,
                'title' => '2 - نقطة التجمع بالطريق الصحراوي / الدائري',
                'scheduled_at' => $tripItem->departure_at->copy()->addMinutes(35),
                'is_next_stop' => false,
                'is_expanded_by_default' => false,
                'theme_variant' => TripStop::THEME_TEAL,
            ]);

            TripStop::create([
                'trip_id' => $tripItem->id,
                'order_number' => 3,
                'title' => "3 - {$toStation}",
                'scheduled_at' => $tripItem->arrival_at,
                'is_next_stop' => false,
                'is_expanded_by_default' => false,
                'theme_variant' => TripStop::THEME_ROSE,
            ]);
        }

        // 6. Seed Sample Bookings (One-Way & Round-Trip)
        if (! empty($caiAlxTrips[0])) {
            $bookingService->createBooking([
                'trip_type' => Booking::TYPE_ONE_WAY,
                'outbound_trip_id' => $caiAlxTrips[0]->id,
                'outbound_seats' => ['A1', 'A2'],
                'passenger_name' => $client1->name,
                'passenger_phone' => $client1->phone,
                'payment_method' => 'mock_card',
                'client_id' => $client1->id,
            ], $client1, 'mobile_app');
        }

        if (! empty($caiAlxTrips[1]) && ! empty($alxCaiTrips[2])) {
            $bookingService->createBooking([
                'trip_type' => Booking::TYPE_ROUND_TRIP,
                'outbound_trip_id' => $caiAlxTrips[1]->id,
                'outbound_seats' => ['B1'],
                'return_trip_id' => $alxCaiTrips[2]->id,
                'return_seats' => ['B2'],
                'passenger_name' => $client2->name,
                'passenger_phone' => $client2->phone,
                'payment_method' => 'cash',
                'client_id' => $client2->id,
            ], $cs, 'cs_dashboard');
        }
    }
}
