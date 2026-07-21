<?php

declare(strict_types=1);

use CraftCms\Cms\Field\Events\LinkTypesResolving;
use CraftCms\Cms\Field\Link;
use CraftCms\Cms\Field\LinkTypeRegistry;
use CraftCms\Cms\Field\LinkTypes\Email;
use CraftCms\Cms\Field\LinkTypes\Url;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    resetResolvedLinkTypes();
});

afterEach(function () {
    resetResolvedLinkTypes();
});

it('resolves link types through the registry while preserving Link caching', function () {
    $registry = app(LinkTypeRegistry::class);
    $registry->register(RegistryLink::class);

    $eventCalls = 0;
    $registeredTypeWasVisible = false;

    Event::listen(LinkTypesResolving::class, function (LinkTypesResolving $event) use (&$eventCalls, &$registeredTypeWasVisible) {
        $eventCalls++;
        $registeredTypeWasVisible = in_array(RegistryLink::class, $event->types, true);
        $event->types = [RegistryLink::class, Email::class];
    });

    $registryTypes = $registry->types();
    $first = Link::types();
    $second = Link::types();

    expect($registryTypes->all())->toBe([RegistryLink::class, Email::class, Url::class])
        ->and(array_keys($first))->toBe(['registry', 'email', 'url'])
        ->and($second)->toBe($first)
        ->and($eventCalls)->toBe(2)
        ->and($registeredTypeWasVisible)->toBeTrue();

    Event::forget(LinkTypesResolving::class);
    resetResolvedLinkTypes();

    expect($registry->types())->toContain(RegistryLink::class, Url::class)
        ->and(Link::types())->toHaveKey('registry', RegistryLink::class)
        ->toHaveKey('url', Url::class);
});

class RegistryLink extends Url
{
    #[Override]
    public static function id(): string
    {
        return 'registry';
    }
}

function resetResolvedLinkTypes(): void
{
    new ReflectionProperty(Link::class, '_types')->setValue(null);
}
