<?php

declare(strict_types=1);

namespace CraftCms\Cms\Image;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Image\Contracts\ImageTransformerInterface;
use Illuminate\Container\Attributes\Singleton;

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
}
