<?php

declare(strict_types=1);

/*
 * DO NOT PUBLISH THE KEY, SECRET AND CERT TO CODE REPOSITORIES
 * FOR SECURITY. PLEASE USE LARAVEL'S .envFILES TO PROTECT
 * SENSITIVE DATA.
 * http://laravel.com/docs/master/configuration#environment-configuration
 *
 *
 * Modify the three constants below to match the keys in your .env, otherwise it will use what you enter
 * on the second line of the key/secret/cert elements
 */
return [

    /*
     * The location of the OAuth interface
     */
    'base' => env('OAUTH_BASE', 'https://auth.vatita.net'),

    /*
     * The path of the endpoint with the user's details (/api/user for VATSIM Connect)
     */
    'userinfo_path' => env('OAUTH_USERINFO_PATH', '/oauth/userinfo'),

    /*
     * The consumer key for your organisation (provided by VATITA Auth)
     */
    'id' => env('OAUTH_CLIENT'),

    /*
    * The secret key for your organisation (provided by VATITA Auth)
    * Do not give this to anyone else or display it to your users. It must be kept server-side
    */
    'secret' => env('OAUTH_SECRET'),

    /**
     * The scopes the user will be requested
     */
    'scopes' => explode(',', (string) env('OAUTH_SCOPES', 'openid,email,groups')),

    /*
     * Members of this group are admin, everybody else is not. Empty means isAdmin is managed by hand.
     */
    'admin_group' => env('OAUTH_ADMIN_GROUP', 'bookings'),

    /*
     * OAuth variable mapping. The full name is split when there is no separate first and last name.
     */
    'mapping_cid' => env('OAUTH_MAPPING_CID', 'vatsim_cid'),
    'mapping_full_name' => env('OAUTH_MAPPING_FULLNAME', 'name'),
    'mapping_first_name' => env('OAUTH_MAPPING_FIRSTNAME', ''),
    'mapping_last_name' => env('OAUTH_MAPPING_LASTNAME', ''),
    'mapping_mail' => env('OAUTH_MAPPING_EMAIL', 'email'),

];
