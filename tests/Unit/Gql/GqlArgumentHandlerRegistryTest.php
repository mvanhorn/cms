<?php

declare(strict_types=1);

use CraftCms\Cms\Gql\ArgumentManager;
use CraftCms\Cms\Gql\Contracts\ArgumentHandlerInterface;
use CraftCms\Cms\Gql\Events\GqlArgumentHandlersResolving;
use CraftCms\Cms\Gql\GqlArgumentHandlerRegistry;
use CraftCms\Cms\Gql\Handlers\RelatedAssets;
use CraftCms\Cms\Gql\Handlers\RelatedEntries;
use CraftCms\Cms\Gql\Handlers\RelatedUsers;
use CraftCms\Cms\Gql\Handlers\Site;
use CraftCms\Cms\Gql\Handlers\SiteId;
use Illuminate\Support\Facades\Event;

it('contains its built-in handlers in order', function () {
    expect(app(GqlArgumentHandlerRegistry::class)->handlers()->all())->toBe([
        'relatedToEntries' => RelatedEntries::class,
        'relatedToAssets' => RelatedAssets::class,
        'relatedToUsers' => RelatedUsers::class,
        'site' => Site::class,
        'siteId' => SiteId::class,
    ]);
});

it('updates and removes handlers without changing their position or instantiating them', function () {
    RegistryArgumentHandler::$instances = 0;
    $registry = app(GqlArgumentHandlerRegistry::class);

    $registry->register('custom', RegistryArgumentHandler::class);
    $registry->register('afterCustom', RegistryArgumentHandler::class);
    $keys = $registry->handlers()->keys()->all();
    $registry->register('custom', AnotherRegistryArgumentHandler::class);
    $keysAfterUpdate = $registry->handlers()->keys()->all();
    $registry->remove('site', 'missing');

    $snapshot = $registry->handlers();
    $snapshot->put('snapshotOnly', RegistryArgumentHandler::class);

    expect($keysAfterUpdate)->toBe($keys)
        ->and($registry->handlers()->get('custom'))->toBe(AnotherRegistryArgumentHandler::class)
        ->and($registry->handlers())->not()->toHaveKey('site')
        ->and($registry->handlers())->not()->toHaveKey('snapshotOnly')
        ->and(RegistryArgumentHandler::$instances)->toBe(0);
});

it('rejects invalid handler registrations', function (string $name, string $handler) {
    expect(fn () => app(GqlArgumentHandlerRegistry::class)->register($name, $handler))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'empty name' => ['', RegistryArgumentHandler::class],
    'invalid contract' => ['custom', stdClass::class],
]);

it('rejects invalid handler removals', function () {
    expect(fn () => app(GqlArgumentHandlerRegistry::class)->remove(''))
        ->toThrow(InvalidArgumentException::class);
});

it('allows resolving listeners to inspect handlers without redispatching', function () {
    $registry = app(GqlArgumentHandlerRegistry::class);
    $calls = 0;
    $handlersSeenDuringResolution = collect();

    Event::listen(GqlArgumentHandlersResolving::class, function () use ($registry, &$calls, &$handlersSeenDuringResolution) {
        $calls++;
        $handlersSeenDuringResolution = $registry->handlers();
    });

    expect($registry->handlers())->toHaveKey('site', Site::class)
        ->and($handlersSeenDuringResolution)->toHaveKey('site', Site::class)
        ->and($calls)->toBe(1);
});

class RegistryArgumentHandler implements ArgumentHandlerInterface
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }

    public function handleArgumentCollection(array $argumentList = []): array
    {
        return $argumentList;
    }

    public function setArgumentManager(ArgumentManager $argumentManager): void {}
}

class AnotherRegistryArgumentHandler extends RegistryArgumentHandler {}
