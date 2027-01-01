<?php

use App\Models\User;
use App\Services\OAuth\VatsimProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;
use function Pest\Laravel\withSession;

/**
 * Let the identity provider answer with these responses, in order.
 */
function fakeIdentityProvider(Response|ConnectException ...$responses): MockHandler
{
    $handler = new MockHandler(array_values($responses));
    $provider = new VatsimProvider();
    $provider->setHttpClient(new Client(['handler' => HandlerStack::create($handler)]));

    app()->instance(VatsimProvider::class, $provider);

    return $handler;
}

/**
 * @param  array<string, mixed>  $body
 */
function idpJson(array $body, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], (string) json_encode($body));
}

/**
 * @param  array<string, mixed>  $claims
 */
function idpUser(array $claims = []): Response
{
    return idpJson([
        'sub' => '0b2f7c0e-0000-0000-0000-000000000000',
        'vatsim_cid' => 1234567,
        'name' => 'Mario De Rossi',
        'email' => 'mario@example.test',
        ...$claims,
    ]);
}

function idpTokens(string $suffix = '1'): Response
{
    return idpJson(['access_token' => 'access-' . $suffix, 'refresh_token' => 'refresh-' . $suffix, 'expires_in' => 3600]);
}

function groupAdmin(): User
{
    return User::factory()->admin()->create([
        'id' => 1234567,
        'access_token' => 'access-1',
        'refresh_token' => 'refresh-1',
        'token_expires' => now()->addHour()->timestamp,
    ]);
}

function loginThroughIdp(): void
{
    withSession(['oauthstate' => 'state'])
        ->get(route('login', ['code' => 'code', 'state' => 'state']))
        ->assertRedirect(route('home'));
}

beforeEach(function (): void {
    config(['oauth.admin_group' => 'bookings']);
});

it('makes members of the admin group admin on login', function (): void {
    fakeIdentityProvider(idpTokens(), idpUser(['groups' => ['bookings', 'wiki']]));

    loginThroughIdp();

    $user = User::findOrFail(1234567);
    assertAuthenticatedAs($user);
    expect($user)
        ->isAdmin->toBeTrue()
        ->name_first->toBe('Mario')
        ->name_last->toBe('De Rossi')
        ->refresh_token->toBe('refresh-1')
        ->and($user->getRawOriginal('refresh_token'))->not->toContain('refresh-1')
        ->and($user->toArray())->not->toHaveKeys(['access_token', 'refresh_token']);
});

it('removes admin on login without the admin group', function (array $claims): void {
    groupAdmin();
    fakeIdentityProvider(idpTokens(), idpUser($claims));

    loginThroughIdp();

    expect(User::findOrFail(1234567))->isAdmin->toBeFalse()->refresh_token->toBeNull();
    assertAuthenticatedAs(User::findOrFail(1234567));
})->with([
    'no groups' => [[]],
    'other groups' => [['groups' => ['bookings-old', 'admin']]],
]);

it('leaves isAdmin alone when no admin group is configured', function (): void {
    config(['oauth.admin_group' => '']);
    User::factory()->admin()->create(['id' => 1234567]);
    fakeIdentityProvider(idpTokens(), idpUser());

    loginThroughIdp();

    expect(User::findOrFail(1234567))->isAdmin->toBeTrue()->refresh_token->toBeNull();
});

it('removes admin from a signed in user within the same request once the group is gone', function (): void {
    $user = groupAdmin();
    fakeIdentityProvider(idpUser());

    actingAs($user)->get(route('admin.events.index'))->assertForbidden();

    expect($user->fresh())->isAdmin->toBeFalse()->refresh_token->toBeNull();
    assertAuthenticatedAs($user);
});

it('checks the group of an admin once a minute', function (): void {
    $user = groupAdmin();
    $idp = fakeIdentityProvider(idpUser(['groups' => ['bookings']]), idpUser());

    actingAs($user)->get(route('admin.events.index'))->assertOk();
    get(route('admin.events.index'))->assertOk();
    expect($idp->count())->toBe(1);

    travel(61)->seconds();
    get(route('admin.events.index'))->assertForbidden();
});

it('refreshes an expired access token and keeps the new refresh token', function (): void {
    $user = groupAdmin();
    $user->forceFill(['token_expires' => now()->subMinute()->timestamp])->save();
    $idp = fakeIdentityProvider(idpTokens('2'), idpUser(['groups' => ['bookings']]));

    actingAs($user)->get(route('admin.events.index'))->assertOk();

    expect($idp->count())->toBe(0)
        ->and($user->fresh())->isAdmin->toBeTrue()->access_token->toBe('access-2')->refresh_token->toBe('refresh-2');
});

it('logs an admin out when the identity provider no longer accepts them', function (): void {
    $user = groupAdmin();
    fakeIdentityProvider(idpJson(['error' => 'invalid_token'], 401), idpJson(['error' => 'invalid_grant'], 400));

    actingAs($user)->get(route('admin.events.index'))->assertRedirect(route('login'));

    assertGuest();
    expect($user->fresh())->isAdmin->toBeFalse();
});

it('makes an admin from before the admin group log in again', function (): void {
    $user = User::factory()->admin()->create();
    fakeIdentityProvider();

    actingAs($user)->get(route('admin.events.index'))->assertRedirect(route('login'));

    assertGuest();
    expect($user->fresh())->isAdmin->toBeFalse();
});

it('keeps admin when the identity provider gives no usable answer', function (Response|ConnectException $response): void {
    $user = groupAdmin();
    fakeIdentityProvider($response);

    actingAs($user)->get(route('admin.events.index'))->assertOk();

    expect($user->fresh())->isAdmin->toBeTrue()->refresh_token->toBe('refresh-1');
})->with([
    'unreachable' => fn (): ConnectException => new ConnectException('down', new Request('GET', '/')),
    'server error' => fn (): Response => new Response(502, [], 'Bad gateway'),
    'unrelated json' => fn (): Response => idpJson(['message' => 'Server error'], 500),
]);

it('does not ask the identity provider about regular users', function (): void {
    fakeIdentityProvider();

    actingAs(User::factory()->create())->get(route('home'))->assertOk();
});

it('returns to the home page when the identity provider refuses the login', function (): void {
    get(route('login', ['error' => 'access_denied', 'state' => 'state']))->assertRedirect(route('home'));

    assertGuest();
});
