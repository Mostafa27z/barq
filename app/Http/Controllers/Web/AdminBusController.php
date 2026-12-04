<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Services\SeatLayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminBusController extends Controller
{
    public function __construct(
        private readonly SeatLayoutService $seatLayoutService,
    ) {}

    public function index(): Response
    {
        $buses = Bus::query()
            ->withCount('trips')
            ->latest()
            ->get()
            ->map(fn (Bus $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'company_name' => $b->company_name,
                'seat_class' => $b->seat_class,
                'plate_number' => $b->plate_number,
                'total_seats' => $b->total_seats,
                'columns_layout' => $b->columns_layout,
                'seats_list' => $b->seats_list,
                'is_active' => $b->is_active,
                'trips_count' => $b->trips_count,
            ]);

        return Inertia::render('Admin/Buses/Index', [
            'buses' => $buses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'seat_class' => ['nullable', 'string', 'max:50'],
            'plate_number' => ['required', 'string', 'max:30', 'unique:buses,plate_number'],
            'total_seats' => ['required', 'integer', 'min:12', 'max:60'],
            'columns_layout' => ['required', 'in:2x2,2x1'],
        ], [
            'name.required' => 'اسم أو موديل الأتوبيس مطلوب.',
            'plate_number.required' => 'رقم اللوحة مطلوب.',
            'plate_number.unique' => 'رقم اللوحة ده مسجل لأتوبيس تاني.',
            'total_seats.min' => 'عدد المقاعد مينفعش يقل عن 12 مقعد.',
        ]);

        Bus::create([
            'name' => $validated['name'],
            'company_name' => $validated['company_name'] ?? 'برق للنقل الجماعي',
            'seat_class' => $validated['seat_class'] ?? 'Standard',
            'plate_number' => $validated['plate_number'],
            'total_seats' => $validated['total_seats'],
            'columns_layout' => $validated['columns_layout'],
            'seats_list' => $this->seatLayoutService->generateSeats(
                (int) $validated['total_seats'],
                $validated['columns_layout'],
            ),
            'is_active' => true,
        ]);

        return back()->with('success', 'تم إضافة الأتوبيس وتوليد خريطة المقاعد بنجاح.');
    }

    public function update(Request $request, Bus $bus): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'seat_class' => ['nullable', 'string', 'max:50'],
            'plate_number' => ['required', 'string', 'max:30', Rule::unique('buses', 'plate_number')->ignore($bus->id)],
            'total_seats' => ['required', 'integer', 'min:12', 'max:60'],
            'columns_layout' => ['required', 'in:2x2,2x1'],
        ]);

        $bus->update([
            'name' => $validated['name'],
            'company_name' => $validated['company_name'] ?? $bus->company_name ?? 'برق للنقل الجماعي',
            'seat_class' => $validated['seat_class'] ?? $bus->seat_class ?? 'Standard',
            'plate_number' => $validated['plate_number'],
            'total_seats' => $validated['total_seats'],
            'columns_layout' => $validated['columns_layout'],
            'seats_list' => $this->seatLayoutService->generateSeats(
                (int) $validated['total_seats'],
                $validated['columns_layout'],
            ),
        ]);

        return back()->with('success', 'تم تحديث بيانات الأتوبيس.');
    }

    public function toggle(Bus $bus): RedirectResponse
    {
        $bus->update(['is_active' => ! $bus->is_active]);

        return back()->with('success', $bus->is_active ? 'تم تشغيل الأتوبيس في الخدمة.' : 'تم إيقاف الأتوبيس للصيانة.');
    }
}
