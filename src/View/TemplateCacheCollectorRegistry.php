<?php

declare(strict_types=1);

namespace CraftCms\Cms\View;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\View\CacheCollectors\DependencyCollector;
use CraftCms\Cms\View\CacheCollectors\ResourceCollector;
use CraftCms\Cms\View\Contracts\CacheCollectorInterface;
use Illuminate\Container\Attributes\Singleton;

/** @extends TypeRegistry<CacheCollectorInterface> */
#[Singleton]
class TemplateCacheCollectorRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(CacheCollectorInterface::class, [
            DependencyCollector::class,
            ResourceCollector::class,
        ], [
            DependencyCollector::class,
            ResourceCollector::class,
        ]);
    }
}
