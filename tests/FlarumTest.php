<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;

it('normalizes the urls and applies the defaults', function (): void {
    $flarum = flarum(config: ['url' => 'forum.test', 'root_domain' => 'https://www.forum.test/path']);

    expect($flarum->url)->toBe('https://forum.test')
        ->and($flarum->root_domain)->toBe('www.forum.test')
        ->and($flarum->verify)->toBeTrue()
        ->and($flarum->cookies_prefix)->toBe('flarum')
        ->and($flarum->isSessionRemembered())->toBeFalse();

    $flarum->isSessionRemembered(true);
    expect($flarum->isSessionRemembered())->toBeTrue();
});

it('generates the cookies', function (): void {
    $cookie = flarum(config: ['cookies_prefix' => 'sso', 'verify_ssl' => false])
        ->generateCookie('token', 'T', Carbon::createFromTimestamp(2_000_000_000));

    expect($cookie->getName())->toBe('sso_token')
        ->and($cookie->getValue())->toBe('T')
        ->and($cookie->getExpiryTime())->toBe(2_000_000_000)
        ->and($cookie->getDomain())->toBe('.forum.test')
        ->and($cookie->isSecureOnly())->toBeFalse()
        ->and($cookie->isHttpOnly())->toBeTrue();
});

it('logs out replacing the token cookies with the logout one', function (): void {
    $flarum = flarum();
    $flarum->loadAddon(RecorderAddon::class);
    $_COOKIE = ['flarum_token' => 'T', 'flarum_remember' => 'T'];

    expect($flarum->logout())->toBeTrue()
        ->and($_COOKIE)->toBe(['flarum_logout' => 'flarum_logout'])
        ->and(RecorderAddon::$calls)->toBe([['afterLogout', [true, true]]]);
});

it('keeps the first user it was asked for', function (): void {
    $flarum = flarum([userResponse()]);

    expect($flarum->user('bob'))->toBe($flarum->user('alice'));
});

it('crashes on the empty page that ends the users list', function (): void {
    // Known bug: the end of the list is never recognized
    flarum([json(['data' => [['type' => 'users', 'id' => '1']]]), json(['data' => []])])->getUsersList('id');
})->throws(Error::class, 'undefined method');
