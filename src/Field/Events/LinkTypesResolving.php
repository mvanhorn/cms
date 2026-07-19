<?php

declare(strict_types=1);

namespace CraftCms\Cms\Field\Events;

use CraftCms\Cms\Field\Link;
use CraftCms\Cms\Field\LinkTypes\BaseLinkType;

/**
 * @see Link::types()
 */
class LinkTypesResolving
{
    public function __construct(
        /** @var class-string<BaseLinkType>[] List of link types. */
        public array $types = [],
    ) {}
}
