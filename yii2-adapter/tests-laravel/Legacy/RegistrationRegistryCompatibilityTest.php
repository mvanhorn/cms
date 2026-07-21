<?php

declare(strict_types=1);

use craft\base\Event as YiiEvent;
use craft\events\RegisterEmailMessagesEvent;
use craft\events\RegisterTemplateRootsEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\services\SystemMessages as LegacySystemMessages;
use craft\services\UserPermissions as LegacyUserPermissions;
use craft\web\View as LegacyView;
use CraftCms\Cms\Plugin\Plugins;
use CraftCms\Cms\Support\Facades\I18N;
use CraftCms\Cms\Support\Facades\Sections;
use CraftCms\Cms\Support\Facades\Sites;
use CraftCms\Cms\Support\Facades\UserGroups;
use CraftCms\Cms\Support\Facades\Volumes;
use CraftCms\Cms\SystemMessage\Models\SystemMessage;
use CraftCms\Cms\SystemMessage\SystemMessageRegistry;
use CraftCms\Cms\SystemMessage\SystemMessages;
use CraftCms\Cms\User\Data\Permission;
use CraftCms\Cms\User\Data\PermissionGroup;
use CraftCms\Cms\User\PermissionGroupRegistry;
use CraftCms\Cms\User\UserPermissions;
use CraftCms\Cms\Utility\Utilities;
use CraftCms\Cms\View\TemplateMode;
use CraftCms\Cms\View\TemplateRootRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Once;

afterEach(function() {
    YiiEvent::off(LegacyUserPermissions::class, LegacyUserPermissions::EVENT_REGISTER_PERMISSIONS);
    YiiEvent::off(LegacyView::class, LegacyView::EVENT_REGISTER_CP_TEMPLATE_ROOTS);
    YiiEvent::off(LegacyView::class, LegacyView::EVENT_REGISTER_SITE_TEMPLATE_ROOTS);
    YiiEvent::off(LegacySystemMessages::class, LegacySystemMessages::EVENT_REGISTER_MESSAGES);
    Once::flush();
});

it('exposes registered system messages to the legacy replacement event', function() {
    I18N::shouldReceive('getSiteLocaleIds')->andReturn(collect([app()->getLocale()]));
    I18N::shouldReceive('translate')->andReturnUsing(fn(string $message) => $message);

    app(SystemMessageRegistry::class)->register('modern', fn() => new SystemMessage([
        'key' => 'modern',
        'heading' => 'Modern message',
        'subject' => 'Modern message',
        'body' => 'Modern message',
    ]));

    $modernMessageWasVisible = false;

    YiiEvent::on(
        LegacySystemMessages::class,
        LegacySystemMessages::EVENT_REGISTER_MESSAGES,
        function(RegisterEmailMessagesEvent $event) use (&$modernMessageWasVisible) {
            $modernMessageWasVisible = collect($event->messages)->contains(
                fn(array $message) => $message['key'] === 'modern',
            );
            $event->messages = [[
                'key' => 'legacy',
                'heading' => 'Legacy message',
                'subject' => 'Legacy message',
                'body' => 'Legacy message',
            ]];
        },
    );

    expect(app(SystemMessageRegistry::class)->messages()->keys()->all())->toBe(['legacy'])
        ->and(app(SystemMessages::class)->getAllDefaultMessages()->keys()->all())->toBe(['legacy'])
        ->and($modernMessageWasVisible)->toBeTrue();

    YiiEvent::off(LegacySystemMessages::class, LegacySystemMessages::EVENT_REGISTER_MESSAGES);
    app()->forgetInstance(SystemMessages::class);

    expect(app(SystemMessages::class)->getAllDefaultMessages())->toHaveKey('modern');
});

it('exposes registered permission groups to the legacy resolving event', function() {
    YiiEvent::off(LegacyUserPermissions::class, LegacyUserPermissions::EVENT_REGISTER_PERMISSIONS);

    app()->instance(Plugins::class, Mockery::mock(Plugins::class, function($mock) {
        $mock->shouldReceive('getAllPlugins')->andReturn([]);
    }));
    app()->instance(Utilities::class, Mockery::mock(Utilities::class, function($mock) {
        $mock->shouldReceive('getAllUtilityTypes')->andReturn(Collection::make());
    }));
    UserGroups::shouldReceive('getAllGroups')->andReturn(Collection::make());
    Sites::shouldReceive('isMultiSite')->andReturnFalse();
    Sections::shouldReceive('getAllSections')->andReturn(Collection::make());
    Volumes::shouldReceive('getAllVolumes')->andReturn(Collection::make());

    app(PermissionGroupRegistry::class)->register(new PermissionGroup(
        heading: 'Modern plugin',
        permissions: collect([new Permission('manageModernPlugin', 'Manage modern plugin')]),
    ));

    $modernGroupWasVisible = false;

    YiiEvent::on(
        LegacyUserPermissions::class,
        LegacyUserPermissions::EVENT_REGISTER_PERMISSIONS,
        function(RegisterUserPermissionsEvent $event) use (&$modernGroupWasVisible) {
            $modernGroupWasVisible = collect($event->permissions)->contains(
                fn(array $group) => $group['heading'] === 'Modern plugin',
            );
            $event->permissions = [[
                'heading' => 'Legacy replacement',
                'permissions' => [],
            ]];
        },
    );

    $service = app(UserPermissions::class);

    expect(app(PermissionGroupRegistry::class)->groups()->pluck('heading')->all())->toBe(['Legacy replacement'])
        ->and($service->getAllPermissions()->pluck('heading')->all())->toBe(['Legacy replacement'])
        ->and($modernGroupWasVisible)->toBeTrue();

    YiiEvent::off(LegacyUserPermissions::class, LegacyUserPermissions::EVENT_REGISTER_PERMISSIONS);
    $service->reset();

    expect($service->getAllPermissions()->pluck('heading'))->toContain('Modern plugin');
});

it('exposes registered template roots to legacy resolving events', function(
    TemplateMode $mode,
    string $legacyEvent,
) {
    YiiEvent::off(LegacyView::class, $legacyEvent);

    app(TemplateRootRegistry::class)->register($mode, 'modern', '/modern');

    $modernRootWasVisible = false;

    YiiEvent::on(LegacyView::class, $legacyEvent, function(RegisterTemplateRootsEvent $event) use (&$modernRootWasVisible) {
        $modernRootWasVisible = isset($event->roots['modern']);
        $event->roots = ['legacy' => '/legacy'];
    });

    Once::flush();
    $registryResolved = app(TemplateRootRegistry::class)->roots($mode);
    $resolved = $mode->templateRoots();

    expect($registryResolved)->toHaveKey('legacy')
        ->not()->toHaveKey('modern')
        ->and($resolved)->toHaveKey('legacy')
        ->not()->toHaveKey('modern')
        ->and($modernRootWasVisible)->toBeTrue();

    YiiEvent::off(LegacyView::class, $legacyEvent);
    Once::flush();

    expect($mode->templateRoots())->toHaveKey('modern');
})->with([
    'control panel' => [TemplateMode::Cp, LegacyView::EVENT_REGISTER_CP_TEMPLATE_ROOTS],
    'site' => [TemplateMode::Site, LegacyView::EVENT_REGISTER_SITE_TEMPLATE_ROOTS],
]);
