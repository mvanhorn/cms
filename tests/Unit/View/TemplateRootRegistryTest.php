<?php

declare(strict_types=1);

use CraftCms\Cms\View\TemplateMode;
use CraftCms\Cms\View\TemplateRootRegistry;

it('keeps ordered template roots separate by mode', function () {
    $registry = app(TemplateRootRegistry::class);

    $registry->register(TemplateMode::Cp, 'plugin', '/first', '/second', '/first');
    $registry->register(TemplateMode::Site, 'plugin', '/site');

    expect($registry->all(TemplateMode::Cp))->toBe(['plugin' => ['/first', '/second']])
        ->and($registry->all(TemplateMode::Site))->toBe(['plugin' => ['/site']]);
});

it('returns snapshots that cannot mutate stored roots', function () {
    $registry = app(TemplateRootRegistry::class);
    $registry->register(TemplateMode::Cp, 'plugin', '/templates');

    $roots = $registry->all(TemplateMode::Cp);
    $roots['plugin'][] = '/changed';

    expect($registry->all(TemplateMode::Cp))->toBe(['plugin' => ['/templates']]);
});

it('removes namespaces within one template mode', function () {
    $registry = app(TemplateRootRegistry::class);
    $registry->register(TemplateMode::Cp, 'plugin', '/first');
    $registry->register(TemplateMode::Cp, 'removed', '/removed');
    $registry->register(TemplateMode::Site, 'plugin', '/site');

    $registry->remove(TemplateMode::Cp, 'removed', 'missing');

    expect($registry->all(TemplateMode::Cp))->toBe(['plugin' => ['/first']])
        ->and($registry->all(TemplateMode::Site))->toBe(['plugin' => ['/site']]);
});
