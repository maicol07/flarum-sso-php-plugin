<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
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
        ->and($cookie->isHttpOnly())->toBeTrue();
});

it('restricts the cookies to HTTPS when the forum uses it', function (string $url, bool $secure): void {
    expect(flarum(config: ['url' => $url, 'verify_ssl' => false])->generateCookie('token')->isSecureOnly())->toBe($secure);
})->with([['https://forum.test', true], ['forum.test', true], ['http://forum.test', false]]);

it('logs out replacing the token cookies with the logout one', function (): void {
    $flarum = flarum();
    $flarum->loadAddon(RecorderAddon::class);
    $_COOKIE = ['flarum_token' => 'T', 'flarum_remember' => 'T'];

    expect($flarum->logout())->toBeTrue()
        ->and($_COOKIE)->toBe(['flarum_logout' => 'flarum_logout'])
        ->and(RecorderAddon::$calls)->toBe([['afterLogout', [true, true]]]);
});

it('returns the requested user, or the current one without a username', function (): void {
    $flarum = flarum([userResponse(), userResponse(6, 'alice')], $history);
    $bob = $flarum->user('Bob');

    expect($flarum->user())->toBe($bob)
        ->and($flarum->user('Bob'))->toBe($bob)
        ->and($flarum->user('bob'))->toBe($bob);

    $alice = $flarum->user('alice');
    expect($alice->id)->toBe(6)
        ->and($flarum->user())->toBe($alice)
        ->and($history)->toHaveCount(2);
});

it('keeps the user while it is being renamed', function (): void {
    $flarum = flarum([userResponse()]);
    $user = $flarum->user('bob');
    $user->attributes->username = 'robert';

    expect($flarum->user('bob'))->toBe($user)
        ->and($flarum->user('robert'))->toBe($user);
});

it('makes the acting user the current one', function (): void {
    $flarum = flarum([userResponse(), userResponse(6, 'alice'), userResponse()]);
    $bob = $flarum->user('bob');
    $flarum->user('alice');
    $bob->update();

    expect($flarum->user())->toBe($bob);
});

it('lists the users of all the pages', function (mixed $filters, array $expected): void {
    $page = static fn (int ...$ids): Response => json(['data' => array_map(
        static fn (int $id): array => ['type' => 'users', 'id' => (string) $id, 'attributes' => ['username' => "user$id"]],
        $ids
    )]);
    $users = flarum([$page(1, 2), $page(7), $page()], $history)->getUsersList($filters);

    expect(json_decode($users->toJson(), true))->toBe($expected)
        ->and(array_map(static function (array $transaction): string {
            parse_str($transaction['request']->getUri()->getQuery(), $query);

            return $query['page']['offset'];
        }, $history))->toBe(['0', '2', '3']);
})->with([
    'one filter' => ['attributes.username', ['user1', 'user2', 'user7']],
    'more filters' => [['id', 'attributes.username'], [
        'id' => [1, 2, 7], 'attributes.username' => ['user1', 'user2', 'user7'],
    ]],
]);

it('lists the whole users without filters', function (): void {
    $users = flarum([json(['data' => [['type' => 'users', 'id' => '1']]]), json(['data' => []])])->getUsersList();

    expect($users->pluck('id')->all())->toBe([1]);
});
