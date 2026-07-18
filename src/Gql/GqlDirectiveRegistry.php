<?php

declare(strict_types=1);

namespace CraftCms\Cms\Gql;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Gql\Directives\Directive;
use CraftCms\Cms\Gql\Directives\FormatDateTime;
use CraftCms\Cms\Gql\Directives\Markdown;
use CraftCms\Cms\Gql\Directives\Money;
use CraftCms\Cms\Gql\Directives\ParseRefs;
use CraftCms\Cms\Gql\Directives\StripTags;
use CraftCms\Cms\Gql\Directives\Transform;
use CraftCms\Cms\Gql\Directives\Trim;
use Illuminate\Container\Attributes\Singleton;

/** @extends TypeRegistry<Directive> */
#[Singleton]
class GqlDirectiveRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(Directive::class, [
            FormatDateTime::class,
            Markdown::class,
            Money::class,
            StripTags::class,
            Trim::class,
            ParseRefs::class,
            Transform::class,
        ]);
    }
}
