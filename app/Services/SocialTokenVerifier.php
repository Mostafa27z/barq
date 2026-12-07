<?php

namespace App\Services;

use App\Contracts\SocialTokenVerifierInterface;
use App\Exceptions\InvalidSocialTokenException;
use App\Models\SocialAccount;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Http;

class SocialTokenVerifier implements SocialTokenVerifierInterface
{
    public function verify(string $provider, string $token): array
    {
        return match ($provider) {
            SocialAccount::PROVIDER_GOOGLE => $this->verifyGoogle($token),
            SocialAccount::PROVIDER_FACEBOOK => $this->verifyFacebook($token),
            default => throw new InvalidSocialTokenException(__('api.auth.social_provider_disabled')),
        };
    }

    private function verifyGoogle(string $idToken): array
    {
        $clientIds = config('services.google.client_ids', []);

        if (empty($clientIds)) {
            throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
        }

        $payload = null;

        foreach ($clientIds as $clientId) {
            try {
                $client = new GoogleClient(['client_id' => $clientId]);
                $verified = $client->verifyIdToken($idToken);
                if (is_array($verified) && ! empty($verified['sub'])) {
                    $payload = $verified;
                    break;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        if (! $payload) {
            throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
        }

        return [
            'provider_id' => (string) $payload['sub'],
            'email' => ! empty($payload['email']) ? mb_strtolower(trim((string) $payload['email'])) : null,
            'email_verified' => (bool) ($payload['email_verified'] ?? false),
            'name' => ! empty($payload['name']) ? trim((string) $payload['name']) : null,
            'avatar' => ! empty($payload['picture']) ? (string) $payload['picture'] : null,
        ];
    }

    private function verifyFacebook(string $accessToken): array
    {
        $appId = config('services.facebook.app_id');
        $appSecret = config('services.facebook.app_secret');

        if (empty($appId) || empty($appSecret)) {
            throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
        }

        try {
            $debugResponse = Http::timeout(10)->get('https://graph.facebook.com/debug_token', [
                'input_token' => $accessToken,
                'access_token' => "{$appId}|{$appSecret}",
            ]);

            if (! $debugResponse->successful()) {
                throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
            }

            $debugData = $debugResponse->json('data', []);
            $isValid = ($debugData['is_valid'] ?? false) === true;
            $tokenAppId = (string) ($debugData['app_id'] ?? '');

            if (! $isValid || $tokenAppId !== (string) $appId) {
                throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
            }

            $meResponse = Http::timeout(10)->get('https://graph.facebook.com/me', [
                'fields' => 'id,name,email,picture.type(large)',
                'access_token' => $accessToken,
            ]);

            if (! $meResponse->successful()) {
                throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
            }

            $me = $meResponse->json();
            if (empty($me['id'])) {
                throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
            }

            return [
                'provider_id' => (string) $me['id'],
                'email' => ! empty($me['email']) ? mb_strtolower(trim((string) $me['email'])) : null,
                'email_verified' => ! empty($me['email']),
                'name' => ! empty($me['name']) ? trim((string) $me['name']) : null,
                'avatar' => ! empty($me['picture']['data']['url']) ? (string) $me['picture']['data']['url'] : null,
            ];
        } catch (InvalidSocialTokenException $e) {
            throw $e;
        } catch (\Throwable) {
            throw new InvalidSocialTokenException(__('api.auth.invalid_social_token'));
        }
    }
}
