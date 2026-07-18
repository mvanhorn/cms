<?php

declare(strict_types=1);

namespace CraftCms\Cms\Element;

use CraftCms\Cms\Address\Elements\Address;
use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\User\Elements\User;
use Illuminate\Container\Attributes\Singleton;

/** @extends TypeRegistry<Element> */
#[Singleton]
class ElementTypeRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(Element::class, [
            Address::class,
            Asset::class,
            Entry::class,
            User::class,
        ]);
    }
}
