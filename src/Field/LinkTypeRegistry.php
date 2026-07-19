<?php

declare(strict_types=1);

namespace CraftCms\Cms\Field;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Field\Events\LinkTypesResolving;
use CraftCms\Cms\Field\LinkTypes\Asset;
use CraftCms\Cms\Field\LinkTypes\BaseLinkType;
use CraftCms\Cms\Field\LinkTypes\Email;
use CraftCms\Cms\Field\LinkTypes\Entry;
use CraftCms\Cms\Field\LinkTypes\Phone;
use CraftCms\Cms\Field\LinkTypes\Sms;
use CraftCms\Cms\Field\LinkTypes\Url;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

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

    #[\Override]
    protected function resolve(Collection $types): Collection
    {
        event($event = new LinkTypesResolving(
            $types->reject(fn (string $type) => $type === Url::class)->all(),
        ));

        return collect([...$event->types, Url::class]);
    }
}
