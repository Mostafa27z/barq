<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminRouteController extends Controller
{
    public function index(): Response
    {
        $routes = BusRoute::query()
            ->with(['fromCity', 'toCity'])
            ->withCount('trips')
            ->latest()
            ->get()
            ->map(fn (BusRoute $r) => [
                'id' => $r->id,
                'from_city_id' => $r->from_city_id,
                'to_city_id' => $r->to_city_id,
                'from_city_name' => $r->fromCity->name,
                'from_city_code' => $r->fromCity->code,
                'to_city_name' => $r->toCity->name,
                'to_city_code' => $r->toCity->code,
                'distance_km' => $r->distance_km,
                'duration_minutes' => $r->duration_minutes,
                'formatted_duration' => $r->formattedDuration(),
                'one_way_price' => (float) $r->one_way_price,
                'round_trip_discount' => (float) $r->round_trip_discount,
                'is_active' => $r->is_active,
                'trips_count' => $r->trips_count,
            ]);

        $cities = City::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code', 'is_active']);

        return Inertia::render('Admin/Routes/Index', [
            'routes' => $routes,
            'cities' => $cities,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_city_id' => ['required', 'integer', 'exists:cities,id', 'different:to_city_id'],
            'to_city_id' => ['required', 'integer', 'exists:cities,id'],
            'distance_km' => ['nullable', 'integer', 'min:1'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'one_way_price' => ['required', 'numeric', 'min:1'],
            'round_trip_discount' => ['nullable', 'numeric', 'min:0'],
        ], [
            'from_city_id.different' => 'لازم مدينة الوصول تكون مختلفة عن مدينة القيام.',
            'duration_minutes.required' => 'مدة الرحلة بالدقايق مطلوبة.',
            'one_way_price.required' => 'سعر التذكرة الذهاب مطلوب.',
        ]);

        $exists = BusRoute::where('from_city_id', $validated['from_city_id'])
            ->where('to_city_id', $validated['to_city_id'])
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'to_city_id' => 'خط السير ده متسجل بالفعل في النظام.',
            ]);
        }

        BusRoute::create([
            'from_city_id' => $validated['from_city_id'],
            'to_city_id' => $validated['to_city_id'],
            'distance_km' => $validated['distance_km'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'one_way_price' => $validated['one_way_price'],
            'round_trip_discount' => $validated['round_trip_discount'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'تم إضافة خط السير بنجاح.');
    }

    public function update(Request $request, BusRoute $busRoute): RedirectResponse
    {
        $validated = $request->validate([
            'distance_km' => ['nullable', 'integer', 'min:1'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'one_way_price' => ['required', 'numeric', 'min:1'],
            'round_trip_discount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $busRoute->update([
            'distance_km' => $validated['distance_km'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'one_way_price' => $validated['one_way_price'],
            'round_trip_discount' => $validated['round_trip_discount'] ?? 0,
        ]);

        return back()->with('success', 'تم تحديث تسعيرة وبيانات خط السير.');
    }

    public function toggle(BusRoute $busRoute): RedirectResponse
    {
        $busRoute->update(['is_active' => ! $busRoute->is_active]);

        return back()->with('success', $busRoute->is_active ? 'تم تفعيل خط السير.' : 'تم إيقاف خط السير.');
    }
}
