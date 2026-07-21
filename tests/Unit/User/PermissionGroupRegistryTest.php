<?php

declare(strict_types=1);

use CraftCms\Cms\User\Data\Permission;
use CraftCms\Cms\User\Data\PermissionGroup;
use CraftCms\Cms\User\PermissionGroupRegistry;

it('returns isolated permission group snapshots', function () {
    $registry = app(PermissionGroupRegistry::class);
    $group = new PermissionGroup(
        heading: 'Plugin',
        permissions: collect([
            new Permission(
                key: 'managePlugin',
                label: 'Manage plugin',
                nested: collect([new Permission('manageNestedPlugin', 'Manage nested plugin')]),
            ),
        ]),
    );
    $registry->register($group);

    $group->heading = 'Changed before read';
    $group->permissions->first()->label = 'Changed before read';

    $snapshot = $registry->registeredGroups();
    $snapshot->first()->heading = 'Changed';
    $snapshot->first()->permissions->first()->label = 'Changed';
    $snapshot->first()->permissions->first()->nested->first()->label = 'Changed';
    $snapshot->push(new PermissionGroup('Added'));

    $stored = $registry->registeredGroups();

    expect($stored)->toHaveCount(1)
        ->and($stored->first()->heading)->toBe('Plugin')
        ->and($stored->first()->permissions->first()->label)->toBe('Manage plugin')
        ->and($stored->first()->permissions->first()->nested->first()->label)->toBe('Manage nested plugin');
});

it('removes permission groups by handle', function () {
    $registry = app(PermissionGroupRegistry::class);

    $registry->register(new PermissionGroup('Before'), new PermissionGroup('Plugin'), new PermissionGroup('After'));
    $registry->remove('before', 'missing');

    expect($registry->registeredGroups()->pluck('handle')->all())->toBe(['plugin', 'after']);
});
