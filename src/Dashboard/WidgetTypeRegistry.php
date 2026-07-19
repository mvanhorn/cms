<?php

declare(strict_types=1);

namespace CraftCms\Cms\Dashboard;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Dashboard\Contracts\WidgetInterface;
use CraftCms\Cms\Dashboard\Events\WidgetTypesResolving;
use CraftCms\Cms\Dashboard\Widgets\CraftSupport;
use CraftCms\Cms\Dashboard\Widgets\Feed;
use CraftCms\Cms\Dashboard\Widgets\MyDrafts;
use CraftCms\Cms\Dashboard\Widgets\NewUsers;
use CraftCms\Cms\Dashboard\Widgets\QuickPost;
use CraftCms\Cms\Dashboard\Widgets\RecentEntries;
use CraftCms\Cms\Dashboard\Widgets\Updates;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

/** @extends TypeRegistry<WidgetInterface> */
#[Singleton]
class WidgetTypeRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(WidgetInterface::class, [
            Feed::class,
            CraftSupport::class,
            NewUsers::class,
            QuickPost::class,
            RecentEntries::class,
            MyDrafts::class,
            Updates::class,
        ]);
    }

    #[\Override]
    protected function resolve(Collection $types): Collection
    {
        event($event = new WidgetTypesResolving($types));

        return $event->types;
    }
}
