<?php

declare(strict_types=1);

namespace CraftCms\Cms\Field;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Field\LinkTypes\Asset;
use CraftCms\Cms\Field\LinkTypes\BaseLinkType;
use CraftCms\Cms\Field\LinkTypes\Email;
use CraftCms\Cms\Field\LinkTypes\Entry;
use CraftCms\Cms\Field\LinkTypes\Phone;
use CraftCms\Cms\Field\LinkTypes\Sms;
use CraftCms\Cms\Field\LinkTypes\Url;
use Illuminate\Container\Attributes\Singleton;

/** @extends TypeRegistry<BaseLinkType> */
#[Singleton]
class LinkTypeRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(BaseLinkType::class, [
            Asset::class,
            Email::class,
            Entry::class,
            Phone::class,
            Sms::class,
            Url::class,
        ], [Url::class]);
    }
}
