<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminCityController extends Controller
{
    public function index(): Response
    {
        $cities = City::query()
            ->withCount(['departingRoutes', 'arrivingRoutes'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Cities/Index', [
            'cities' => $cities,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'size:3', 'alpha', 'unique:cities,code'],
            'station_name' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'اسم المحافظة مطلوب.',
            'code.required' => 'كود المحافظة مطلوب (3 حروف إنجليزي).',
            'code.size' => 'كود المحافظة لازم يكون 3 حروف بالظبط زي CAI.',
            'code.unique' => 'الكود ده مستخدم لمحافظة تانية.',
        ]);

        City::create([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'station_name' => $validated['station_name'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'تم إضافة المحافظة بنجاح.');
    }

    public function update(Request $request, City $city): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'size:3', 'alpha', Rule::unique('cities', 'code')->ignore($city->id)],
            'station_name' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'اسم المحافظة مطلوب.',
            'code.size' => 'كود المحافظة لازم يكون 3 حروف بالظبط.',
            'code.unique' => 'الكود ده مستخدم لمحافظة تانية.',
        ]);

        $city->update([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'station_name' => $validated['station_name'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return back()->with('success', 'تم تحديث بيانات المحافظة.');
    }

    public function toggle(City $city): RedirectResponse
    {
        $city->update(['is_active' => ! $city->is_active]);

        $msg = $city->is_active ? 'تم تفعيل المحافظة للحجز.' : 'تم إيقاف المحافظة مؤقتاً.';

        return back()->with('success', $msg);
    }
}
