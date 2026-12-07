<?php

namespace Tests\Feature;

use App\Contracts\SocialTokenVerifierInterface;
use App\Exceptions\InvalidSocialTokenException;
use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\SendOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_successfully_with_phone_and_optional_email(): void
    {
        Notification::fake();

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

        Notification::assertNothingSent();
    }

    public function test_register_with_email_sends_verification_otp_without_link(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register', [
            'name' => 'يوسف إبراهيم',
            'phone' => '01012345678',
            'email' => 'youssef@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertStatus(201);

        $user = User::where('email', 'youssef@example.com')->firstOrFail();

        Notification::assertSentTo($user, SendOtpNotification::class, function (SendOtpNotification $notification) use ($user) {
            $mail = $notification->toMail($user);

            return $notification->purpose === OtpCode::PURPOSE_EMAIL_VERIFICATION
                && preg_match('/^\d{6}$/', $notification->otp) === 1
                && empty($mail->actionUrl);
        });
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

    public function test_user_can_update_profile_and_changing_email_resets_verification(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'phone' => '01011112222',
            'email' => 'original@example.com',
            'email_verified_at' => now(),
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
                        'email_verified_at' => null,
                    ],
                ],
            ]);

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_user_can_send_and_verify_email_with_otp(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'email' => 'verify@example.com',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $sendResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/send-otp');

        $sendResponse->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => ['expires_in_minutes']]);

        $capturedOtp = null;
        Notification::assertSentTo($user, SendOtpNotification::class, function (SendOtpNotification $notification) use (&$capturedOtp) {
            $capturedOtp = $notification->otp;

            return $notification->purpose === OtpCode::PURPOSE_EMAIL_VERIFICATION;
        });

        $this->assertNotNull($capturedOtp);

        // Resend cooldown prevents immediate re-send
        $cooldownResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/send-otp');
        $cooldownResponse->assertStatus(429)->assertJson(['success' => false]);

        $verifyResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/verify-otp', [
                'otp' => $capturedOtp,
            ]);

        $verifyResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('otp_codes', [
            'email' => 'verify@example.com',
            'purpose' => OtpCode::PURPOSE_EMAIL_VERIFICATION,
        ]);

        // Re-sending after verification fails cleanly
        $alreadyVerifiedResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/send-otp');
        $alreadyVerifiedResponse->assertStatus(400)->assertJson(['success' => false]);
    }

    public function test_email_otp_verification_fails_without_email_or_with_expired_or_wrong_otp(): void
    {
        $userWithoutEmail = User::factory()->unverified()->create(['email' => null]);
        $noEmailToken = $userWithoutEmail->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $noEmailToken)
            ->postJson('/api/auth/email/send-otp')
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $user = User::factory()->unverified()->create(['email' => 'wrongotp@example.com']);
        $token = $user->createToken('test')->plainTextToken;

        OtpCode::create([
            'user_id' => $user->id,
            'email' => 'wrongotp@example.com',
            'purpose' => OtpCode::PURPOSE_EMAIL_VERIFICATION,
            'code' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/verify-otp', ['otp' => '000000'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Expired OTP
        OtpCode::where('email', 'wrongotp@example.com')->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/verify-otp', ['otp' => '123456'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_otp_is_invalidated_after_max_failed_attempts(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'attempts@example.com']);
        $token = $user->createToken('test')->plainTextToken;

        OtpCode::create([
            'user_id' => $user->id,
            'email' => 'attempts@example.com',
            'purpose' => OtpCode::PURPOSE_EMAIL_VERIFICATION,
            'code' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        for ($i = 0; $i < OtpCode::MAX_ATTEMPTS - 1; $i++) {
            $this->withHeader('Authorization', 'Bearer ' . $token)
                ->postJson('/api/auth/email/verify-otp', ['otp' => '000000'])
                ->assertStatus(422);
        }

        // 5th failed attempt locks and deletes the OTP
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/verify-otp', ['otp' => '000000'])
            ->assertStatus(429);

        // Even the real code no longer works
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/email/verify-otp', ['otp' => '654321'])
            ->assertStatus(422);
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

    public function test_forgot_password_sends_otp_without_link_and_handles_missing_user(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'missing@example.com',
        ])->assertStatus(404)->assertJson(['success' => false]);

        $user = User::factory()->create(['email' => 'reset@example.com']);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'reset@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => ['expires_in_minutes']]);

        Notification::assertSentTo($user, SendOtpNotification::class, function (SendOtpNotification $notification) use ($user) {
            $mail = $notification->toMail($user);

            return $notification->purpose === OtpCode::PURPOSE_PASSWORD_RESET
                && preg_match('/^\d{6}$/', $notification->otp) === 1
                && empty($mail->actionUrl);
        });
    }

    public function test_verify_reset_otp_and_reset_password_succeeds_and_revokes_tokens(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'reset@example.com']);
        $user->createToken('old-device');

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'reset@example.com',
        ])->assertStatus(200);

        $capturedOtp = null;
        Notification::assertSentTo($user, SendOtpNotification::class, function (SendOtpNotification $notification) use (&$capturedOtp) {
            $capturedOtp = $notification->otp;

            return $notification->purpose === OtpCode::PURPOSE_PASSWORD_RESET;
        });

        // Optional pre-verification endpoint does not consume the OTP
        $this->postJson('/api/auth/verify-reset-otp', [
            'email' => 'reset@example.com',
            'otp' => $capturedOtp,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $response = $this->postJson('/api/auth/reset-password', [
            'email' => 'reset@example.com',
            'otp' => $capturedOtp,
            'password' => 'NewResetPassword123!',
            'password_confirmation' => 'NewResetPassword123!',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('NewResetPassword123!', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseMissing('otp_codes', [
            'email' => 'reset@example.com',
            'purpose' => OtpCode::PURPOSE_PASSWORD_RESET,
        ]);
    }

    public function test_auth_endpoints_support_english_lang_option_and_themed_emails(): void
    {
        Notification::fake();

        // Unauthenticated 401 in English
        $this->getJson('/api/auth/me?lang=en')
            ->assertStatus(401)
            ->assertHeader('Content-Language', 'en')
            ->assertJson([
                'success' => false,
                'message' => __('api.unauthenticated', [], 'en'),
            ]);

        // Register with lang=en sends themed English verification email
        $registerRes = $this->postJson('/api/auth/register', [
            'lang' => 'en',
            'name' => 'Youssef Ibrahim',
            'phone' => '01055556666',
            'email' => 'youssef.en@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $registerRes->assertStatus(201)
            ->assertHeader('Content-Language', 'en')
            ->assertJson([
                'success' => true,
                'message' => __('api.auth.registered', [], 'en'),
                'data' => [
                    'user' => [
                        'role_label' => 'Client',
                    ],
                ],
            ]);

        $user = User::where('email', 'youssef.en@example.com')->firstOrFail();

        Notification::assertSentTo($user, SendOtpNotification::class, function (SendOtpNotification $notification) use ($user) {
            $html = (string) $notification->toMail($user)->render();

            return $notification->mailLocale === 'en'
                && str_contains($html, 'dir="ltr"')
                && str_contains($html, 'Barq Express')
                && str_contains($html, '#0d5c63')
                && str_contains($html, '#f97316')
                && str_contains($html, $notification->otp);
        });

        // Login failure & validation error in English
        $this->postJson('/api/auth/login', [
            'lang' => 'en',
            'login' => '01055556666',
            'password' => 'WrongPass123!',
        ])->assertStatus(401)->assertJson([
            'success' => false,
            'message' => __('api.auth.invalid_credentials', [], 'en'),
        ]);

        $this->postJson('/api/auth/forgot-password', [
            'lang' => 'en',
            'email' => 'missing-en@example.com',
        ])->assertStatus(404)->assertJson([
            'success' => false,
            'message' => __('api.auth.email_not_found', [], 'en'),
        ]);

        // Arabic themed email check
        $arNotification = new SendOtpNotification('654321', OtpCode::PURPOSE_PASSWORD_RESET, 10, 'ar');
        $arHtml = (string) $arNotification->toMail($user)->render();
        $this->assertStringContainsString('dir="rtl"', $arHtml);
        $this->assertStringContainsString('برق للنقل الجماعي', $arHtml);
        $this->assertStringContainsString('#0d5c63', $arHtml);
        $this->assertStringContainsString('654321', $arHtml);
    }

    public function test_social_auth_rejects_forged_tokens_and_disabled_apple_provider(): void
    {
        config()->set('services.google.client_ids', ['test-google-client-id']);
        config()->set('services.facebook.app_id', 'fb-app-id');
        config()->set('services.facebook.app_secret', 'fb-app-secret');

        // Forged Google id_token is rejected with 401
        $this->postJson('/api/auth/social', [
            'lang' => 'en',
            'provider' => 'google',
            'token' => 'fake.invalid.id_token',
        ])->assertStatus(401)->assertJson([
            'success' => false,
            'message' => __('api.auth.invalid_social_token', [], 'en'),
        ]);

        // Forged Facebook access_token is rejected with 401 via Graph debug_token
        Http::fake([
            'https://graph.facebook.com/debug_token*' => Http::response([
                'data' => ['is_valid' => false],
            ], 200),
        ]);

        $this->postJson('/api/auth/social', [
            'lang' => 'en',
            'provider' => 'facebook',
            'token' => 'fake-fb-token',
        ])->assertStatus(401)->assertJson([
            'success' => false,
            'message' => __('api.auth.invalid_social_token', [], 'en'),
        ]);

        // Apple is temporarily disabled (422 validation)
        $this->postJson('/api/auth/social', [
            'lang' => 'en',
            'provider' => 'apple',
            'token' => 'apple-identity-token',
        ])->assertStatus(422)->assertJsonValidationErrors(['provider']);
    }

    public function test_user_can_register_and_login_via_verified_social_tokens(): void
    {
        $fakeVerifier = new class implements SocialTokenVerifierInterface {
            public array $map = [];

            public function verify(string $provider, string $token): array
            {
                if (! isset($this->map["{$provider}:{$token}"])) {
                    throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
                }

                return $this->map["{$provider}:{$token}"];
            }
        };

        $fakeVerifier->map = [
            'google:valid-google-token' => [
                'provider_id' => 'google-uid-12345',
                'email' => 'social@example.com',
                'email_verified' => true,
                'name' => 'Google User',
                'avatar' => 'https://example.com/avatar.jpg',
            ],
            'facebook:valid-fb-link-token' => [
                'provider_id' => 'fb-uid-999',
                'email' => 'social@example.com',
                'email_verified' => true,
                'name' => 'FB User',
                'avatar' => 'https://example.com/fb-avatar.jpg',
            ],
            'facebook:valid-fb-new-token' => [
                'provider_id' => 'fb-uid-777',
                'email' => null,
                'email_verified' => false,
                'name' => null,
                'avatar' => null,
            ],
            'google:unverified-email-token' => [
                'provider_id' => 'google-uid-unverified',
                'email' => 'social@example.com',
                'email_verified' => false,
                'name' => 'Attacker User',
                'avatar' => null,
            ],
            'google:admin-email-token' => [
                'provider_id' => 'google-uid-admin',
                'email' => 'admin@barq.eg',
                'email_verified' => true,
                'name' => 'Admin Spoof',
                'avatar' => null,
            ],
        ];

        $this->app->instance(SocialTokenVerifierInterface::class, $fakeVerifier);

        // 1. Register with verified Google token without phone (201, is_new_user = true, needs_phone = true)
        // Spoofed email/name/provider_id in body are ignored in favor of verified token claims
        $googleRes = $this->postJson('/api/auth/social', [
            'lang' => 'en',
            'provider' => 'google',
            'token' => 'valid-google-token',
            'provider_id' => 'spoofed-id',
            'email' => 'spoofed@example.com',
            'name' => 'Spoofed Name',
            'device_name' => 'flutter_android',
        ]);

        $googleRes->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => __('api.auth.social_registered', [], 'en'),
                'data' => [
                    'is_new_user' => true,
                    'token_type' => 'Bearer',
                    'user' => [
                        'name' => 'Google User',
                        'email' => 'social@example.com',
                        'phone' => null,
                        'avatar' => 'https://example.com/avatar.jpg',
                        'needs_phone' => true,
                        'role' => 'client',
                    ],
                ],
            ]);

        $userId = $googleRes->json('data.user.id');

        // 2. Logging in again with the same Google token returns existing user (200, is_new_user = false)
        $repeatRes = $this->postJson('/api/auth/social', [
            'lang' => 'en',
            'provider' => 'google',
            'token' => 'valid-google-token',
        ]);

        $repeatRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => __('api.auth.logged_in', [], 'en'),
                'data' => [
                    'is_new_user' => false,
                    'user' => ['id' => $userId],
                ],
            ]);

        // 3. Linking Facebook with the same verified email links to the same user
        $fbLinkRes = $this->postJson('/api/auth/social', [
            'provider' => 'facebook',
            'token' => 'valid-fb-link-token',
        ]);

        $fbLinkRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_new_user' => false,
                    'user' => ['id' => $userId],
                ],
            ]);

        // 4. Unverified email does NOT hijack the existing user account
        $unverifiedRes = $this->postJson('/api/auth/social', [
            'provider' => 'google',
            'token' => 'unverified-email-token',
        ]);
        $unverifiedRes->assertStatus(201);
        $this->assertNotEquals($userId, $unverifiedRes->json('data.user.id'));
        $this->assertNull($unverifiedRes->json('data.user.email'));

        // 5. Register with Facebook (different user, no email, optional phone, fallback name)
        $fbRes = $this->postJson('/api/auth/social', [
            'provider' => 'facebook',
            'token' => 'valid-fb-new-token',
            'phone' => '01077778888',
        ]);

        $fbRes->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_new_user' => true,
                    'user' => [
                        'phone' => '01077778888',
                        'needs_phone' => false,
                    ],
                ],
            ]);

        // 6. Non-client role (admin) cannot be logged into via social auth (403)
        User::factory()->create([
            'email' => 'admin@barq.eg',
            'role' => User::ROLE_ADMIN,
        ]);
        $this->postJson('/api/auth/social', [
            'lang' => 'en',
            'provider' => 'google',
            'token' => 'admin-email-token',
        ])->assertStatus(403);

        // 7. Suspended social user gets 403
        User::where('id', $userId)->update(['is_active' => false]);
        $this->postJson('/api/auth/social', [
            'lang' => 'en',
            'provider' => 'google',
            'token' => 'valid-google-token',
        ])->assertStatus(403)->assertJson([
            'success' => false,
            'message' => __('api.account_inactive', [], 'en'),
        ]);
    }
}
