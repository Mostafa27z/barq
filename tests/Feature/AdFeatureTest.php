<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_ads_api_returns_active_ads_in_order_and_respects_lang(): void
    {
        Storage::fake('public');

        $second = Ad::create([
            'title' => 'إعلان ثاني',
            'description' => 'وصف الإعلان الثاني',
            'image_path' => 'ads/second.jpg',
            'duration_seconds' => 8,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $first = Ad::create([
            'title' => 'إعلان أول',
            'description' => 'وصف الإعلان الأول',
            'image_url' => 'https://example.com/ad1.jpg',
            'duration_seconds' => 5,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Ad::create([
            'title' => 'إعلان متوقف',
            'description' => 'لن يظهر في التطبيق',
            'image_url' => 'https://example.com/inactive.jpg',
            'duration_seconds' => 10,
            'sort_order' => 0,
            'is_active' => false,
        ]);

        $resAr = $this->getJson('/api/v1/ads');
        $resAr->assertStatus(200)
            ->assertHeader('Content-Language', 'ar')
            ->assertJson([
                'success' => true,
                'message' => __('api.ads.fetched', [], 'ar'),
            ])
            ->assertJsonCount(2, 'data.ads')
            ->assertJsonPath('data.ads.0.id', $first->id)
            ->assertJsonPath('data.ads.0.title', 'إعلان أول')
            ->assertJsonPath('data.ads.0.description', 'وصف الإعلان الأول')
            ->assertJsonPath('data.ads.0.image', 'https://example.com/ad1.jpg')
            ->assertJsonPath('data.ads.0.duration', 5)
            ->assertJsonPath('data.ads.0.duration_seconds', 5)
            ->assertJsonPath('data.ads.1.id', $second->id);

        $resEn = $this->getJson('/api/v1/ads?lang=en');
        $resEn->assertStatus(200)
            ->assertHeader('Content-Language', 'en')
            ->assertJson([
                'success' => true,
                'message' => __('api.ads.fetched', [], 'en'),
            ]);
    }

    public function test_admin_can_create_update_toggle_and_delete_ads_with_image_upload(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Create with uploaded image
        $file1 = UploadedFile::fake()->image('banner1.jpg', 800, 400);
        $storeRes = $this->actingAs($admin)->post('/admin/ads', [
            'title' => 'عرض الشتاء',
            'description' => 'خصم خاص على رحلات الغردقة',
            'image' => $file1,
            'duration_seconds' => 7,
            'sort_order' => 1,
        ]);
        $storeRes->assertRedirect();

        $ad = Ad::firstOrFail();
        $this->assertSame('عرض الشتاء', $ad->title);
        $this->assertSame(7, $ad->duration_seconds);
        $this->assertNotNull($ad->image_path);
        Storage::disk('public')->assertExists($ad->image_path);
        $oldPath = $ad->image_path;

        // Update with new image replaces old file
        $file2 = UploadedFile::fake()->image('banner2.png', 800, 400);
        $updateRes = $this->actingAs($admin)->put("/admin/ads/{$ad->id}", [
            'title' => 'عرض الشتاء المحدث',
            'description' => 'وصف محدث للإعلان',
            'image' => $file2,
            'duration_seconds' => 12,
            'sort_order' => 2,
        ]);
        $updateRes->assertRedirect();

        $ad->refresh();
        $this->assertSame('عرض الشتاء المحدث', $ad->title);
        $this->assertSame(12, $ad->duration_seconds);
        $this->assertNotSame($oldPath, $ad->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($ad->image_path);

        // Toggle inactive
        $this->actingAs($admin)->patch("/admin/ads/{$ad->id}/toggle")->assertRedirect();
        $this->assertFalse($ad->fresh()->is_active);

        // Delete removes file and record
        $deletedPath = $ad->image_path;
        $this->actingAs($admin)->delete("/admin/ads/{$ad->id}")->assertRedirect();
        $this->assertDatabaseMissing('ads', ['id' => $ad->id]);
        Storage::disk('public')->assertMissing($deletedPath);
    }

    public function test_non_admin_users_cannot_manage_ads(): void
    {
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $cs = User::factory()->create(['role' => User::ROLE_CUSTOMER_SERVICE]);

        $this->actingAs($client)->get('/admin/ads')->assertStatus(403);
        $this->actingAs($cs)->get('/admin/ads')->assertStatus(403);
        $this->actingAs($cs)->post('/admin/ads', [
            'title' => 'Test',
            'description' => 'Desc',
            'image_url' => 'https://example.com/a.jpg',
            'duration_seconds' => 5,
        ])->assertStatus(403);
    }
}
