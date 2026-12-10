<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AdminAdController extends Controller
{
    public function index(): Response
    {
        $ads = Ad::query()
            ->orderBy('sort_order')
            ->latest('id')
            ->get()
            ->map(fn (Ad $ad) => [
                'id' => $ad->id,
                'title' => $ad->title,
                'description' => $ad->description,
                'image_url' => $ad->resolvedImageUrl(),
                'has_external_url' => ! empty($ad->image_url),
                'external_image_url' => $ad->image_url,
                'duration_seconds' => $ad->duration_seconds,
                'sort_order' => $ad->sort_order,
                'is_active' => $ad->is_active,
                'created_at' => $ad->created_at?->format('Y-m-d'),
            ]);

        return Inertia::render('Admin/Ads/Index', [
            'ads' => $ads,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
            'image' => ['required_without:image_url', 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'image_url' => ['nullable', 'url', 'max:500'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'title.required' => 'عنوان الإعلان مطلوب.',
            'description.required' => 'وصف الإعلان مطلوب.',
            'image.required_without' => 'لازم ترفع صورة للإعلان أو تحط رابط صورة.',
            'image.image' => 'الملف المرفوع لازم يكون صورة.',
            'image.max' => 'حجم الصورة مينفعش يزيد عن 4 ميجا.',
            'image_url.url' => 'رابط الصورة مش صحيح.',
            'duration_seconds.required' => 'مدة ظهور الإعلان بالثواني مطلوبة.',
            'duration_seconds.min' => 'مدة الظهور لازم تكون ثانية واحدة على الأقل.',
            'duration_seconds.max' => 'مدة الظهور مينفعش تزيد عن 300 ثانية.',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('ads', 'public');
        }

        Ad::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'image_path' => $imagePath,
            'image_url' => $imagePath ? null : ($validated['image_url'] ?? null),
            'duration_seconds' => (int) $validated['duration_seconds'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('success', 'تم إضافة الإعلان بنجاح.');
    }

    public function update(Request $request, Ad $ad): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'image_url' => ['nullable', 'url', 'max:500'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'title.required' => 'عنوان الإعلان مطلوب.',
            'description.required' => 'وصف الإعلان مطلوب.',
            'image.image' => 'الملف المرفوع لازم يكون صورة.',
            'image.max' => 'حجم الصورة مينفعش يزيد عن 4 ميجا.',
            'image_url.url' => 'رابط الصورة مش صحيح.',
            'duration_seconds.required' => 'مدة ظهور الإعلان بالثواني مطلوبة.',
            'duration_seconds.min' => 'مدة الظهور لازم تكون ثانية واحدة على الأقل.',
            'duration_seconds.max' => 'مدة الظهور مينفعش تزيد عن 300 ثانية.',
        ]);

        $imagePath = $ad->image_path;
        $imageUrl = $ad->image_url;

        if ($request->hasFile('image')) {
            if ($ad->image_path) {
                Storage::disk('public')->delete($ad->image_path);
            }
            $imagePath = $request->file('image')->store('ads', 'public');
            $imageUrl = null;
        } elseif (! empty($validated['image_url'])) {
            if ($ad->image_path) {
                Storage::disk('public')->delete($ad->image_path);
            }
            $imagePath = null;
            $imageUrl = $validated['image_url'];
        }

        $ad->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'image_path' => $imagePath,
            'image_url' => $imageUrl,
            'duration_seconds' => (int) $validated['duration_seconds'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return back()->with('success', 'تم تحديث الإعلان بنجاح.');
    }

    public function toggle(Ad $ad): RedirectResponse
    {
        $ad->update(['is_active' => ! $ad->is_active]);

        return back()->with('success', $ad->is_active ? 'تم تفعيل الإعلان.' : 'تم إيقاف الإعلان.');
    }

    public function destroy(Ad $ad): RedirectResponse
    {
        if ($ad->image_path) {
            Storage::disk('public')->delete($ad->image_path);
        }

        $ad->delete();

        return back()->with('success', 'تم حذف الإعلان بنجاح.');
    }
}
