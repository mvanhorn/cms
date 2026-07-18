<?php

declare(strict_types=1);

use CraftCms\Cms\Dashboard\Dashboard;
use CraftCms\Cms\Dashboard\Widgets\Widget;
use CraftCms\Cms\Tests\TestClasses\TestPlugin\src\TestPlugin;

beforeEach(function () {
    app()->forgetInstance(TestPlugin::class);
});

it('registers configured widget types', function () {
    $plugin = TestPlugin::create([
        'handle' => 'test-plugin',
        'name' => 'Test Plugin',
    ]);

    $plugin->setWidgets([TestPluginWidgetType::class]);
    $plugin->bootHasWidgets();

    expect(app(Dashboard::class)->getAllWidgetTypes())->toContain(TestPluginWidgetType::class);
});

it('does not register widget types when none are configured', function () {
    $dashboard = app(Dashboard::class);
    $types = $dashboard->getAllWidgetTypes()->all();
    $plugin = TestPlugin::create([
        'handle' => 'test-plugin',
        'name' => 'Test Plugin',
    ]);

    $plugin->bootHasWidgets();

    expect($dashboard->getAllWidgetTypes()->all())->toBe($types);
});

abstract class TestPluginWidgetType extends Widget {}
