<?php

declare(strict_types=1);

namespace App\Services\OAuth;

use League\OAuth2\Client\Provider\GenericProvider;

class VatsimProvider extends GenericProvider
{
    /**
     * Initializes the provider variable.
     */
    public function __construct()
    {
        parent::__construct([
            'clientId'                => config('oauth.id'),    // The client ID assigned to you by the provider
            'clientSecret'            => config('oauth.secret'),   // The client password assigned to you by the provider
            'redirectUri'             => route('login'),
            'urlAuthorize'            => config('oauth.base') . '/oauth/authorize',
            'urlAccessToken'          => config('oauth.base') . '/oauth/token',
            'urlResourceOwnerDetails' => config('oauth.base') . config('oauth.userinfo_path'),
            'scopes'                  => config('oauth.scopes'),
            'scopeSeparator'          => ' ',
            'timeout'                 => 5,
        ]);
    }

    public function getOAuthProperty(string $property, mixed $data): mixed
    {
        return data_get($data, str_replace('-', '.', $property)) ?: false;
    }
}
