<?php

declare(strict_types=1);

namespace CraftCms\Cms\View;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\View\CacheCollectors\DependencyCollector;
use CraftCms\Cms\View\CacheCollectors\ResourceCollector;
use CraftCms\Cms\View\Contracts\CacheCollectorInterface;
use CraftCms\Cms\View\Events\TemplateCacheCollectorsResolving;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

/** @extends TypeRegistry<CacheCollectorInterface> */
#[Singleton]
class TemplateCacheCollectorRegistry extends TypeRegistry
{
    private const array CoreTypes = [
        DependencyCollector::class,
        ResourceCollector::class,
    ];

    public function __construct()
    {
        parent::__construct(CacheCollectorInterface::class, self::CoreTypes, self::CoreTypes);
    }

    #[\Override]
    protected function resolve(Collection $types): Collection
    {
        event($event = new TemplateCacheCollectorsResolving($types->diff(self::CoreTypes)));

        return $event->types
            ->prepend(ResourceCollector::class)
            ->prepend(DependencyCollector::class);
    }
}
