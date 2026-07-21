<?php

declare(strict_types=1);

use CraftCms\Cms\Tests\TestClasses\TestPlugin\src\TestPlugin;
use CraftCms\Cms\User\Data\Permission;
use CraftCms\Cms\User\PermissionGroupRegistry;

beforeEach(function () {
    app()->forgetInstance(TestPlugin::class);
});

afterEach(fn () => app()->forgetInstance(TestPlugin::class));

it('registers a permission group for the plugin permissions', function () {
    $plugin = TestPlugin::create([
        'handle' => 'test-plugin',
        'name' => 'Test Plugin',
    ]);

    $plugin->setPermissions([
        new Permission('managePlugin', 'Manage plugin'),
    ]);

    $plugin->bootHasPermissions();

    $groups = app(PermissionGroupRegistry::class)->registeredGroups();

    expect($groups)->toHaveCount(1)
        ->and($groups->first()->heading)->toBe('Test Plugin')
        ->and($groups->first()->permissions->pluck('key')->all())->toBe(['managePlugin']);
});

it('does not register an empty permission group', function () {
    $plugin = TestPlugin::create([
        'handle' => 'test-plugin',
        'name' => 'Test Plugin',
    ]);

    $plugin->bootHasPermissions();

    expect(app(PermissionGroupRegistry::class)->registeredGroups())->toBeEmpty();
});

it('rejects invalid permission definitions', function () {
    $plugin = TestPlugin::create([
        'handle' => 'test-plugin',
        'name' => 'Test Plugin',
    ]);

    $plugin->setPermissions(['not-a-permission']);

    $plugin->bootHasPermissions();
})->throws(Exception::class, sprintf(
    'Each permission returned from `getPermissions()` needs to be an instance of `%s`',
    Permission::class,
));
