<?php

declare(strict_types=1);

namespace CraftCms\Cms\Image;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Image\Contracts\ImageTransformerInterface;
use CraftCms\Cms\Image\Events\ImageTransformersResolving;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

/** @extends TypeRegistry<ImageTransformerInterface> */
#[Singleton]
class ImageTransformerRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(ImageTransformerInterface::class, [
            ImageTransformer::class,
        ]);
    }

    #[\Override]
    protected function resolve(Collection $types): Collection
    {
        event($event = new ImageTransformersResolving($types->all()));

        return collect($event->types);
    }
}
