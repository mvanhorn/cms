<?php

declare(strict_types=1);

namespace CraftCms\Cms\Element;

use CraftCms\Cms\Address\Elements\Address;
use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Element\Contracts\ElementInterface;
use CraftCms\Cms\Element\Events\ElementTypesResolving;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\User\Elements\User;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

/** @extends TypeRegistry<ElementInterface> */
#[Singleton]
class ElementTypeRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(ElementInterface::class, [
            Address::class,
            Asset::class,
            Entry::class,
            User::class,
        ]);
    }

    #[\Override]
    protected function resolve(Collection $types): Collection
    {
        event($event = new ElementTypesResolving($types->all()));

        return collect($event->types);
    }
}
