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

it('unloads and configures the requested addon', function (): void {
    $flarum = flarum();
    $flarum->loadAddon(EmptyAddon::class);
    $flarum->loadAddon(RecorderAddon::class);

    $addons = (new ReflectionProperty($flarum, 'addons'))->getValue($flarum);
    expect($flarum->setAddonProperties(RecorderAddon::class, ['option' => 1]))->toBe($flarum)
        ->and($addons[0]->option)->toBeNull()
        ->and($addons[1]->option)->toBe(1)
        ->and($flarum->unloadAddon(EmptyAddon::class))->toBe($flarum)
        ->and($flarum->isAddonLoaded(EmptyAddon::class))->toBeFalse()
        ->and($flarum->action_hook('custom'))->toBeNull()
        ->and($flarum->unloadAddon(RecorderAddon::class)->action_hook('custom'))->toBe(-1);
});

it('rejects the addons that are not loaded', function (string $method, array $arguments): void {
    $flarum = flarum();
    $flarum->loadAddon(RecorderAddon::class);
    $flarum->$method(EmptyAddon::class, ...$arguments);
})->with([['unloadAddon', []], ['setAddonProperties', [['option' => 1]]]])
    ->throws(InvalidArgumentException::class, 'EmptyAddon');

it('loads an addon after the ones it requires', function (): void {
    $flarum = flarum();
    $flarum->loadAddon(RecorderAddon::class);
    $flarum->loadAddon(DependentAddon::class);

    expect($flarum->isAddonLoaded(RecorderAddon::class))->toBeTrue()
        ->and($flarum->isAddonLoaded(DependentAddon::class))->toBeTrue();
});

it('does not load an addon without the ones it requires', function (): void {
    flarum()->loadAddon(DependentAddon::class);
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
