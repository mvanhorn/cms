<?php

declare(strict_types=1);

namespace CraftCms\Cms\Image\Events;

use CraftCms\Cms\Image\Contracts\ImageTransformerInterface;

class ImageTransformersResolving
{
    /**
     * @param  class-string<ImageTransformerInterface>[]  $types
     */
    public function __construct(
        public array $types = [],
    ) {}
}
