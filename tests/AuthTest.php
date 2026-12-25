<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Psr7\Response;
use Maicol07\SSO\Addons\Groups;

it('logs in with the given password and sets the session cookie', function (): void {
    $flarum = flarum([userResponse(), json(['token' => 'T'])], $history);
    $_COOKIE['flarum_logout'] = 'flarum_logout';
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeTrue()
        ->and($history)->toHaveCount(2)
        ->and(sent($history[1]))->toBe(['POST', '/api/token', [
            'identification' => 'bob', 'password' => 'pass', 'remember' => false,
        ]])
        ->and($_COOKIE)->toBe(['flarum_token' => 'T']);
});

it('sets the remember cookie when the session is remembered', function (): void {
    $flarum = flarum([userResponse(), json(['token' => 'T'])], $history, ['remember' => true]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeTrue()
        ->and(sent($history[1])[2]['remember'])->toBeTrue()
        ->and($_COOKIE)->toBe(['flarum_remember' => 'T']);
});

it('requires a password', function (): void {
    flarum()->user()->login();
})->throws(RuntimeException::class, "User's password not set");

it('falls back to the legacy password when the user exists', function (): void {
    $flarum = flarum([userResponse(), new Response(401), userResponse(), json(['token' => 'T'])], $history);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeTrue()
        ->and(sent($history[3])[2]['password'])->toBe(hash('sha256', 'bobsecret'));
});

it('replaces the legacy password when the migration is enabled', function (): void {
    $flarum = flarum([
        userResponse(), new Response(401), userResponse(), json(['token' => 'old']), userResponse(), json(['token' => 'new']),
    ], $history, ['migrate_legacy_passwords' => true]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeTrue()
        ->and(sent($history[4]))->toBe(['PATCH', '/api/users/5', ['data' => ['attributes' => ['password' => 'pass']]]])
        ->and(sent($history[5])[2]['password'])->toBe('pass')
        ->and($_COOKIE)->toBe(['flarum_token' => 'new']);
});

it('keeps the legacy password when Flarum rejects the new one', function (): void {
    $flarum = flarum([
        userResponse(), new Response(401), userResponse(), json(['token' => 'old']), new Response(422),
    ], $history, ['migrate_legacy_passwords' => true]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeTrue()->and($_COOKIE)->toBe(['flarum_token' => 'old']);
});

it('fails when the legacy password is rejected too', function (): void {
    $flarum = flarum([userResponse(), new Response(401), userResponse(), new Response(401)]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeFalse()->and($_COOKIE)->toBe([]);
});

it('signs up a missing user during login', function (): void {
    $flarum = flarum([
        new Response(404), new Response(401), new Response(404), userResponse(), json(['token' => 'T']),
    ], $history);
    $flarum->loadAddon(RecorderAddon::class);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeTrue()
        ->and(sent($history[3]))->toBe(['POST', '/api/users', ['data' => [
            'type' => 'users', 'attributes' => ['username' => 'bob', 'password' => 'pass'],
        ]]])
        ->and(array_column(RecorderAddon::$calls, 0))->toBe(['beforeLogin', 'afterSignup', 'afterLogin'])
        ->and($user->id)->toBe(5);
});

it('sets the groups of the users signed up during login', function (): void {
    $flarum = flarum([
        new Response(404), new Response(401), new Response(404), userResponse(), json(['token' => 'T']),
        json(['data' => [['type' => 'groups', 'id' => '4', 'attributes' => ['nameSingular' => 'Novice']]]]), userResponse(),
    ], $history);
    $flarum->loadAddon(Groups::class);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';
    $user->relationships->groups = ['Novice'];

    expect($user->login())->toBeTrue()
        ->and(sent($history[6]))->toBe(['PATCH', '/api/users/5', ['data' => [
            'relationships' => ['groups' => ['data' => [['type' => 'groups', 'id' => 4]]]],
        ]]]);
});

it('fails the login when no token is returned after the signup', function (): void {
    $flarum = flarum([new Response(404), new Response(401), new Response(404), userResponse(), new Response(401)]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeFalse()->and($_COOKIE)->toBe([]);
});

it('fails the login when the signup is rejected', function (): void {
    $flarum = flarum([new Response(404), new Response(401), new Response(404), new Response(422)]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';

    expect($user->login())->toBeFalse();
});

it('rethrows the other errors of the user search during login', function (): void {
    $flarum = flarum([userResponse(), new Response(401), new Response(403)]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';
    $user->login();
})->throws(ClientException::class, '403');

it('does not treat a 404 with a custom reason phrase as a missing user', function (): void {
    $flarum = flarum([userResponse(), new Response(401), new Response(404, [], null, '1.1', 'Nope')]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';
    $user->login();
})->throws(ClientException::class, 'Nope');

it('rethrows the other token errors', function (): void {
    $flarum = flarum([userResponse(), new Response(500)]);
    $user = $flarum->user('bob');
    $user->attributes->password = 'pass';
    $user->login();
})->throws(ServerException::class);

it('rethrows the other signup errors', function (): void {
    flarum([new Response(403)])->user()->signup();
})->throws(ClientException::class, '403');

it('lets the addons replace login and signup', function (): void {
    $flarum = flarum();
    $flarum->loadAddon(ReplaceAuthAddon::class);

    expect($flarum->user()->login())->toBeTrue()
        ->and($flarum->user()->signup())->toBeTrue();
});
