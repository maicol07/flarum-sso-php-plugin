<?php

declare(strict_types=1);

use Maicol07\SSO\Addons\Groups;
use Maicol07\SSO\Exceptions\MissingRequiredAddonException;

it('passes the action arguments as a single array', function (): void {
    $flarum = flarum();
    expect($flarum->action_hook('custom', 1, 2))->toBe(-1)
        ->and($flarum->filter_hook('custom', 1))->toBe(-1)
        ->and($flarum->loadAddon(RecorderAddon::class))->toBe(0)
        ->and($flarum->loadAddon(EmptyAddon::class))->toBe(1)
        ->and($flarum->action_hook('custom', 1, 2))->toBeNull()
        ->and(RecorderAddon::$calls)->toBe([['record', [[1, 2]]]]);
});

it('unloads and configures the first addon, whatever the requested one', function (): void {
    // Known bug: the class name is searched among the instances, so it is never found
    $flarum = flarum();
    $flarum->loadAddon(RecorderAddon::class);
    $flarum->loadAddon(EmptyAddon::class);

    $addons = (new ReflectionProperty($flarum, 'addons'))->getValue($flarum);
    expect($flarum->setAddonProperties(EmptyAddon::class, ['option' => 1]))->toBe($flarum)
        ->and($addons[0]->option)->toBe(1)
        ->and($addons[1]->option)->toBeNull()
        ->and($flarum->unloadAddon(EmptyAddon::class))->toBe($flarum)
        ->and($flarum->action_hook('custom'))->toBe(-1);
});

it('never finds the required addons', function (): void {
    // Known bug: see above
    $flarum = flarum();
    $flarum->loadAddon(RecorderAddon::class);

    expect($flarum->isAddonLoaded(RecorderAddon::class))->toBeFalse();
    $flarum->loadAddon(DependentAddon::class);
})->throws(MissingRequiredAddonException::class, 'RecorderAddon');

it('sets the groups, creating the missing ones', function (): void {
    $flarum = flarum([
        userResponse(),
        json(['data' => [['type' => 'groups', 'id' => '4', 'attributes' => ['nameSingular' => 'Novice']]]]),
        json(['data' => ['type' => 'groups', 'id' => '9']]),
        userResponse(),
    ], $history);
    $flarum->loadAddon(Groups::class);
    $user = $flarum->user('bob');
    $user->relationships->groups = ['Premium', '', 3, 'Novice'];
    $flarum->action_hook('after_update');

    expect(sent($history[2]))->toBe(['POST', '/api/groups', ['data' => [
        'type' => 'groups', 'attributes' => ['namePlural' => 'Premium', 'nameSingular' => 'Premium'],
    ]]])
        ->and(sent($history[3]))->toBe(['PATCH', '/api/users/5', ['data' => ['relationships' => ['groups' => ['data' => [
            ['type' => 'groups', 'id' => 9], ['type' => 'groups', 'id' => 4],
        ]]]]]])
        ->and($user->getDirtyRelationships())->toBe([]);
});

it('does not touch the groups without a user id or without changes', function (): void {
    $flarum = flarum([], $history);
    $flarum->loadAddon(Groups::class);
    $flarum->user()->relationships->groups = ['Premium'];
    $flarum->action_hook('after_login');

    $fetched = flarum([userResponse()], $fetchedHistory);
    $fetched->loadAddon(Groups::class);
    $fetched->user('bob');
    $fetched->action_hook('after_login');

    expect($history)->toBe([])->and($fetchedHistory)->toHaveCount(1);
});
