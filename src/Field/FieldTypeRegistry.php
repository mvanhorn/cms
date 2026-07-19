<?php

declare(strict_types=1);

namespace CraftCms\Cms\Field;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Field\Contracts\FieldInterface;
use CraftCms\Cms\Field\Events\FieldTypesResolving;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

/** @extends TypeRegistry<FieldInterface> */
#[Singleton]
class FieldTypeRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(FieldInterface::class, [
            Addresses::class,
            Assets::class,
            ButtonGroup::class,
            Checkboxes::class,
            Color::class,
            ContentBlock::class,
            Country::class,
            Date::class,
            Dropdown::class,
            Email::class,
            Entries::class,
            Icon::class,
            Json::class,
            Lightswitch::class,
            Link::class,
            Markdown::class,
            Matrix::class,
            Money::class,
            MultiSelect::class,
            Number::class,
            PlainText::class,
            RadioButtons::class,
            Range::class,
            Table::class,
            Time::class,
            Users::class,
        ]);
    }

    #[\Override]
    protected function resolve(Collection $types): Collection
    {
        event($event = new FieldTypesResolving($types));

        return $event->types;
    }
}
