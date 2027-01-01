<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\OAuth\VatsimProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Token\AccessTokenInterface;
use Throwable;
use UnexpectedValueException;

/**
 * Keeps isAdmin equal to the membership of the admin group at the identity provider.
 */
class AdminGroupService
{
    private const int SECONDS_BETWEEN_CHECKS = 60;

    public function __construct(protected VatsimProvider $provider)
    {
    }

    /**
     * Without an admin group, isAdmin is managed by hand.
     */
    public function isEnabled(): bool
    {
        return (bool) config('oauth.admin_group');
    }

    /**
     * Set isAdmin from the claims of a fresh login. Only admins are checked again later, so only their tokens are kept.
     */
    public function syncFromLogin(User $user, mixed $claims, AccessTokenInterface $token): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        if (! $this->isInAdminGroup($claims)) {
            $this->revoke($user);

            return;
        }

        $wasAdmin = $user->isAdmin;
        $user->forceFill(['isAdmin' => true]);
        $this->storeToken($user, $token);

        if (! $wasAdmin) {
            activity()->by($user)->on($user)->log('Admin granted');
        }
    }

    /**
     * Check the group of an admin again, at most once a minute, and revoke admin if it is gone.
     *
     * @return bool False when the user has to log in again
     */
    public function recheck(User $user): bool
    {
        if (! $this->isEnabled() || ! $user->isAdmin) {
            return true;
        }

        // Local login accounts don't exist at the identity provider
        if ($user->refresh_token === null && app()->isLocal()) {
            return true;
        }

        // Also keeps parallel requests from using the single-use refresh token twice
        if (! Cache::add('admin-group-check:' . $user->id, true, self::SECONDS_BETWEEN_CHECKS)) {
            return true;
        }

        try {
            $claims = $this->fetchClaims($user);
        } catch (Throwable $throwable) {
            Log::warning('Could not check the admin group', ['user' => $user->id, 'error' => $throwable->getMessage()]);

            return true;
        }

        if ($claims === null) {
            $this->revoke($user);

            return false;
        }

        if (! $this->isInAdminGroup($claims)) {
            $this->revoke($user);
        }

        return true;
    }

    /**
     * @return array<string, mixed>|null Null when the identity provider no longer accepts the user's tokens
     */
    private function fetchClaims(User $user): ?array
    {
        if ($user->access_token !== null && $user->token_expires > now()->timestamp) {
            try {
                return $this->claimsFor($user, $user->access_token);
            } catch (IdentityProviderException $exception) {
                if ($exception->getMessage() !== 'invalid_token') {
                    throw $exception;
                }
            }
        }

        if ($user->refresh_token === null) {
            return null;
        }

        try {
            $token = $this->provider->getAccessToken('refresh_token', ['refresh_token' => $user->refresh_token]);
        } catch (IdentityProviderException $identityProviderException) {
            if ($identityProviderException->getMessage() === 'invalid_grant') {
                return null;
            }

            throw $identityProviderException;
        }

        // The old refresh token is used up, so save the new one before anything else can fail
        $this->storeToken($user, $token);

        return $this->claimsFor($user, $token->getToken());
    }

    /**
     * @return array<string, mixed>
     */
    private function claimsFor(User $user, string $accessToken): array
    {
        $claims = $this->provider->getResourceOwner(new AccessToken(['access_token' => $accessToken]))->toArray();

        // Anything that isn't about this user must not be read as "has no groups"
        if ((int) $this->provider->getOAuthProperty(config('oauth.mapping_cid'), $claims) !== $user->id) {
            throw new UnexpectedValueException('Unexpected userinfo response');
        }

        return $claims;
    }

    private function isInAdminGroup(mixed $claims): bool
    {
        return in_array(config('oauth.admin_group'), (array) data_get($claims, 'groups', []), true);
    }

    private function storeToken(User $user, AccessTokenInterface $token): void
    {
        $user->forceFill([
            'access_token' => $token->getToken(),
            'refresh_token' => $token->getRefreshToken(),
            'token_expires' => $token->getExpires(),
        ])->save();
    }

    private function revoke(User $user): void
    {
        $wasAdmin = $user->isAdmin;

        $user->forceFill([
            'isAdmin' => false,
            'access_token' => null,
            'refresh_token' => null,
            'token_expires' => null,
        ])->save();

        if ($wasAdmin) {
            activity()->on($user)->log('Admin revoked');
        }
    }
}
