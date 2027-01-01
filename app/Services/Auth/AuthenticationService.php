<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\PreAccessService;
use App\Services\OAuth\VatsimProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;

class AuthenticationService
{
    public function __construct(
        protected VatsimProvider $provider,
        protected PreAccessService $preAccess,
        protected AdminGroupService $adminGroup,
    ) {
    }

    /**
     * Exchange an OAuth authorization code for user data and log the user in.
     *
     * @return array{user: User, data: array{cid: mixed, first_name: mixed, last_name: mixed, email: mixed}}|null
     */
    public function authenticateFromOAuth(Request $request): ?array
    {
        try {
            $accessToken = $this->provider->getAccessToken('authorization_code', [
                'code' => $request->input('code'),
            ]);
        } catch (IdentityProviderException) {
            return null;
        }

        /** @var \League\OAuth2\Client\Token\AccessToken $accessToken */
        $resourceOwner = json_decode(json_encode($this->provider->getResourceOwner($accessToken)->toArray()));

        $data = [
            'cid' => $this->provider->getOAuthProperty(config('oauth.mapping_cid'), $resourceOwner),
            'first_name' => $this->provider->getOAuthProperty(config('oauth.mapping_first_name'), $resourceOwner),
            'last_name' => $this->provider->getOAuthProperty(config('oauth.mapping_last_name'), $resourceOwner),
            'email' => $this->provider->getOAuthProperty(config('oauth.mapping_mail'), $resourceOwner),
        ];

        // VATITA Auth only shares the full name
        if (! $data['first_name'] || ! $data['last_name']) {
            $fullName = trim((string) $this->provider->getOAuthProperty(config('oauth.mapping_full_name'), $resourceOwner));
            $data['first_name'] = Str::before($fullName, ' ');
            $data['last_name'] = trim(Str::after($fullName, $data['first_name']));
        }

        if (! $data['cid'] || ! $data['first_name'] || ! $data['email']) {
            return null;
        }

        $user = $this->upsertUser($data);
        $this->adminGroup->syncFromLogin($user, $resourceOwner, $accessToken);

        auth()->login($user, true);
        activity()->log('Login');

        return ['user' => $user, 'data' => $data];
    }

    /**
     * Create or update the user record.
     */
    protected function upsertUser(array $data): User
    {
        $account = User::updateOrCreate(
            ['id' => $data['cid']],
            [
                'name_first' => $data['first_name'],
                'name_last' => $data['last_name'],
                'email' => $data['email'],
            ]
        );

        if (! $account->is_preaccess && $this->preAccess->cids()->contains((int) $data['cid'])) {
            $account->forceFill(['is_preaccess' => true])->save();
        }

        return $account;
    }
}
