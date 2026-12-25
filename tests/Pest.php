<?php

declare(strict_types=1);

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Maicol07\Flarum\Api\Client;
use Maicol07\SSO\Addons\Core;
use Maicol07\SSO\Flarum;

/** Records the hooks it receives: [method, arguments]. */
class RecorderAddon extends Core
{
    public static array $calls = [];

    public mixed $option = null;

    protected $actions = [
        'custom' => 'record',
        'before_login' => 'beforeLogin',
        'after_login' => 'afterLogin',
        'after_signup' => 'afterSignup',
        'after_logout' => 'afterLogout',
    ];

    public function __call(string $name, array $arguments): void
    {
        self::$calls[] = [$name, $arguments];
    }
}

class EmptyAddon extends Core
{
    public mixed $option = null;
}

class DependentAddon extends Core
{
    protected $required = [RecorderAddon::class];
}

class ReplaceAuthAddon extends Core
{
    protected $filters = ['replace_login' => 'replace', 'replace_signup' => 'replace'];

    public function replace(): bool
    {
        return true;
    }
}

pest()->beforeEach(function (): void {
    RecorderAddon::$calls = [];
    $_COOKIE = [];
})->in(__DIR__);

/**
 * Flarum instance answering with the given responses; the requests sent end up in $history.
 *
 * @param  Response[]  $responses
 */
function flarum(array $responses = [], ?array &$history = null, array $config = []): Flarum
{
    $flarum = new Flarum($config + [
        'url' => 'https://forum.test',
        'root_domain' => 'forum.test',
        'api_key' => 'key',
        'password_token' => 'secret',
    ]);

    $history = [];
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));
    $flarum->api = new Client('https://forum.test', ['token' => 'key'], ['handler' => $stack]);

    return $flarum;
}

function json(array $body, int $status = 200): Response
{
    return new Response($status, [], json_encode($body, JSON_THROW_ON_ERROR));
}

function userResponse(int $id = 5, string $username = 'bob', int $groupId = 1, string $groupName = 'Admin'): Response
{
    return json([
        'data' => [
            'type' => 'users',
            'id' => (string) $id,
            'attributes' => ['username' => $username, 'email' => "$username@forum.test"],
            'relationships' => ['groups' => ['data' => [['type' => 'groups', 'id' => (string) $groupId]]]],
        ],
        'included' => [
            ['type' => 'groups', 'id' => (string) $groupId, 'attributes' => ['nameSingular' => $groupName]],
        ],
    ]);
}

/** @return array{string, string, mixed} Method, path and decoded body of a recorded request */
function sent(array $transaction): array
{
    $request = $transaction['request'];

    return [$request->getMethod(), $request->getUri()->getPath(), json_decode((string) $request->getBody(), true)];
}
