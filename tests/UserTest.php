<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Response;

it('fetches the user on creation', function (): void {
    $user = flarum([userResponse()], $history)->user('bob');

    expect(sent($history[0]))->toBe(['GET', '/api/users/bob', null])
        ->and($user->id)->toBe(5)
        ->and($user->isAdmin)->toBeTrue()
        ->and($user->getAttributes())->toBe(['username' => 'bob', 'email' => 'bob@forum.test'])
        ->and($user->getDirtyAttributes())->toBe([])
        ->and($user->getRelationships())->toBe(['groups' => ['Admin']])
        ->and($user->getDirtyRelationships())->toBe([]);
});

it('marks as admin only the members of group 1', function (): void {
    expect(flarum([userResponse(groupId: 4, groupName: 'Mods')])->user('bob')->isAdmin)->toBeFalse();
});

it('updates the admin status on every fetch', function (): void {
    $user = flarum([userResponse(), userResponse(groupId: 4, groupName: 'Mods')])->user('bob');
    $user->fetch();

    expect($user->isAdmin)->toBeFalse()
        ->and($user->getRelationships())->toBe(['groups' => ['Mods']]);
});

it('has no id when the user does not exist', function (): void {
    expect(flarum([new Response(404)])->user('bob')->id)->toBeNull();
});

it('rethrows the other fetch errors', function (): void {
    flarum([new Response(403)])->user('bob');
})->throws(ClientException::class, '403');

it('tracks the dirty attributes and relationships', function (): void {
    $user = flarum()->user();
    $user->attributes->email = 'a@forum.test';
    $user->relationships->groups = ['A'];
    $user->relationships->groups[] = 'B';

    expect($user->getDirtyAttributes())->toBe(['username' => null, 'email' => 'a@forum.test'])
        ->and($user->getDirtyRelationships())->toBe(['groups' => ['A', 'B']])
        ->and($user->getRelationships())->toBe(['groups' => ['A', 'B']])
        ->and(isset($user->attributes->email, $user->relationships->groups))->toBeTrue()
        ->and(isset($user->attributes->bio))->toBeFalse()
        ->and($user->attributes->bio)->toBeNull();

    $user->attributes->clearDirty();
    expect($user->getDirtyAttributes())->toBe([])
        ->and($user->attributes->email)->toBe('a@forum.test');
});

it('tracks the arrays changed in place', function (): void {
    $user = flarum([userResponse()])->user('bob');
    $user->relationships->groups[] = 'Premium';
    expect($user->getDirtyRelationships())->toBe(['groups' => ['Admin', 'Premium']]);

    $user->relationships->clearDirty();
    expect($user->getDirtyRelationships())->toBe([])
        ->and($user->getRelationships())->toBe(['groups' => ['Admin', 'Premium']]);

    $user->relationships->groups[] = 'Novice';
    expect($user->getDirtyRelationships())->toBe(['groups' => ['Admin', 'Premium', 'Novice']]);

    $new = flarum()->user();
    $new->relationships->groups[] = 'Premium';
    expect($new->getDirtyRelationships())->toBe(['groups' => ['Premium']]);
});

it('does not add the attributes that are only read', function (): void {
    $user = flarum([userResponse()])->user('bob');

    expect($user->attributes->bio)->toBeNull()
        ->and($user->getAttributes())->not->toHaveKey('bio')
        ->and($user->getDirtyAttributes())->toBe([]);

    $user->attributes->bio = null;
    expect($user->getDirtyAttributes())->toBe(['bio' => null]);
});

it('updates only the dirty attributes', function (): void {
    $user = flarum([userResponse(), userResponse()], $history)->user('bob');
    $user->attributes->bio = 'Hi';

    expect($user->update())->toBeTrue()
        ->and(sent($history[1]))->toBe(['PATCH', '/api/users/5', ['data' => ['attributes' => ['bio' => 'Hi']]]])
        ->and($user->getDirtyAttributes())->toBe([]);
});

it('keeps the dirty attributes when the update answers with another user', function (): void {
    $user = flarum([userResponse(), userResponse(6)])->user('bob');
    $user->attributes->bio = 'Hi';

    expect($user->update())->toBeFalse()
        ->and($user->getDirtyAttributes())->toBe(['bio' => 'Hi']);
});

it('fetches the user before updating it when the id is missing', function (): void {
    $user = flarum([userResponse(), userResponse()], $history)->user();
    $user->attributes->username = 'bob';
    $user->attributes->email = 'new@forum.test';
    $user->relationships->groups = ['Premium'];

    expect($user->update())->toBeTrue()
        ->and(sent($history[1])[2])->toBe(['data' => ['attributes' => ['email' => 'new@forum.test']]])
        ->and($user->getDirtyRelationships())->toBe(['groups' => ['Premium']]);
});

it('does not update a missing user', function (): void {
    $user = flarum([new Response(404), new Response(404)], $history)->user('bob');

    expect($user->update())->toBeFalse()->and($history)->toHaveCount(2);
});

it('deletes the user and its cookies', function (): void {
    $user = flarum([userResponse(), new Response(204)], $history)->user('bob');
    $_COOKIE = ['flarum_token' => 'T', 'flarum_remember' => 'T'];

    expect($user->delete())->toBeTrue()
        ->and(sent($history[1]))->toBe(['DELETE', '/api/users/5', null])
        ->and($_COOKIE)->toBe([]);
});

it('returns false when deleting a missing user', function (): void {
    expect(flarum([userResponse(), new Response(404)])->user('bob')->delete())->toBeFalse()
        ->and(flarum()->user()->delete())->toBeFalse();
});

it('rethrows the other delete errors', function (): void {
    flarum([userResponse(), new Response(403)])->user('bob')->delete();
})->throws(ClientException::class, '403');
