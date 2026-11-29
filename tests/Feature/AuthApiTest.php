<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_successfully_with_phone_and_optional_email(): void
    {
        $payload = [
            'name' => 'يوسف إبراهيم',
            'phone' => '01012345678',
            'email' => null,
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'device_name' => 'flutter-test',
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'phone', 'email', 'role', 'role_label'],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'name' => 'يوسف إبراهيم',
                        'phone' => '01012345678',
                        'role' => 'client',
                    ],
                    'token_type' => 'Bearer',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'phone' => '01012345678',
            'role' => User::ROLE_CLIENT,
        ]);
    }

    public function test_register_fails_without_phone_or_with_invalid_data(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['name', 'phone', 'email', 'password']);
    }

    public function test_user_can_login_with_phone_or_email(): void
    {
        User::factory()->create([
            'phone' => '01099887766',
            'email' => 'alice@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $byPhone = $this->postJson('/api/auth/login', [
            'login' => '01099887766',
            'password' => 'Secret123!',
        ]);
        $byPhone->assertStatus(200)->assertJson(['success' => true]);

        $byEmail = $this->postJson('/api/auth/login', [
            'email' => 'alice@example.com',
            'password' => 'Secret123!',
        ]);
        $byEmail->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'phone' => '01099887766',
            'email' => 'alice@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login' => '01099887766',
            'password' => 'WrongPassword',
        ]);

        $response->assertStatus(401)->assertJson(['success' => false]);
    }

    public function test_authenticated_user_can_fetch_own_profile(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'phone' => $user->phone,
                    ],
                ],
            ]);
    }

    public function test_unauthenticated_request_fails(): void
    {
        $response = $this->getJson('/api/auth/me');
        $response->assertStatus(401);
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'phone' => '01011112222',
            'email' => 'original@example.com',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/auth/profile', [
                'name' => 'Updated Name',
                'phone' => '01033334444',
                'email' => 'updated@example.com',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'name' => 'Updated Name',
                        'phone' => '01033334444',
                        'email' => 'updated@example.com',
                    ],
                ],
            ]);
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/auth/change-password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
    }

    public function test_change_password_fails_with_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/auth/change-password', [
                'current_password' => 'WrongPassword',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['current_password']);
    }

    public function test_user_can_logout_current_token(): void
    {
        $user = User::factory()->create();
        $tokenObj1 = $user->createToken('device1');
        $tokenObj2 = $user->createToken('device2');

        $response = $this->withHeader('Authorization', 'Bearer ' . $tokenObj1->plainTextToken)
            ->postJson('/api/auth/logout');

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenObj1->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $tokenObj2->accessToken->id]);
    }

    public function test_user_can_logout_from_all_devices(): void
    {
        $user = User::factory()->create();
        $user->createToken('device1');
        $token = $user->createToken('device2')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/logout-all');

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_forgot_password_sends_link_for_registered_user(): void
    {
        User::factory()->create(['email' => 'reset@example.com']);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'reset@example.com',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_reset_password_succeeds_with_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);
        $token = Password::broker()->createToken($user);

        $response = $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'NewResetPassword123!',
            'password_confirmation' => 'NewResetPassword123!',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('NewResetPassword123!', $user->password));
    }
}
