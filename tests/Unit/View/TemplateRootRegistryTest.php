<?php

declare(strict_types=1);

use CraftCms\Cms\View\Events\CpTemplateRootsResolving;
use CraftCms\Cms\View\TemplateMode;
use CraftCms\Cms\View\TemplateRootRegistry;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Once;

it('keeps ordered template roots separate by mode', function () {
    $registry = app(TemplateRootRegistry::class);

    $registry->register(TemplateMode::Cp, 'plugin', '/first', '/second', '/first');
    $registry->register(TemplateMode::Site, 'plugin', '/site');

    expect($registry->roots(TemplateMode::Cp))->toBe(['plugin' => ['/first', '/second']])
        ->and($registry->roots(TemplateMode::Site))->toBe(['plugin' => ['/site']]);
});

it('returns snapshots that cannot mutate stored roots', function () {
    $registry = app(TemplateRootRegistry::class);
    $registry->register(TemplateMode::Cp, 'plugin', '/templates');

    $roots = $registry->roots(TemplateMode::Cp);
    $roots['plugin'][] = '/changed';

    expect($registry->roots(TemplateMode::Cp))->toBe(['plugin' => ['/templates']]);
});

it('removes namespaces within one template mode', function () {
    $registry = app(TemplateRootRegistry::class);
    $registry->register(TemplateMode::Cp, 'plugin', '/first');
    $registry->register(TemplateMode::Cp, 'removed', '/removed');
    $registry->register(TemplateMode::Site, 'plugin', '/site');

    $registry->remove(TemplateMode::Cp, 'removed', 'missing');

    expect($registry->roots(TemplateMode::Cp))->toBe(['plugin' => ['/first']])
        ->and($registry->roots(TemplateMode::Site))->toBe(['plugin' => ['/site']]);
});

it('resolves event changes through both the registry and template mode', function () {
    $registry = app(TemplateRootRegistry::class);
    $registry->register(TemplateMode::Cp, 'registered', '/registered');
    $calls = 0;
    $rootsSeenDuringResolution = [];

    Event::listen(CpTemplateRootsResolving::class, function (CpTemplateRootsResolving $event) use ($registry, &$calls, &$rootsSeenDuringResolution) {
        $calls++;
        expect($event->roots)->toHaveKey('registered');
        $rootsSeenDuringResolution = $registry->roots(TemplateMode::Cp);

        $event->roots = ['/Event/' => '/event'];
    });

    Once::flush();

    expect($registry->roots(TemplateMode::Cp))->toBe(['event' => ['/event']])
        ->and(TemplateMode::Cp->templateRoots())->toBe(['event' => ['/event']])
        ->and($rootsSeenDuringResolution)->toBe(['registered' => ['/registered']])
        ->and($calls)->toBe(2);

    Event::forget(CpTemplateRootsResolving::class);
    Once::flush();

    expect($registry->roots(TemplateMode::Cp))->toBe(['registered' => ['/registered']]);
});
