<?php

namespace App\Contracts;

use App\Exceptions\InvalidSocialTokenException;

interface SocialTokenVerifierInterface
{
    /**
     * Verify a provider token and return trusted user identity claims.
     *
     * @return array{
     *     provider_id: string,
     *     email: ?string,
     *     email_verified: bool,
     *     name: ?string,
     *     avatar: ?string
     * }
     *
     * @throws InvalidSocialTokenException
     */
    public function verify(string $provider, string $token): array;
}
