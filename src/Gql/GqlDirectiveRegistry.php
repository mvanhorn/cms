<?php

declare(strict_types=1);

namespace CraftCms\Cms\Gql;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Gql\Data\GqlSchema;
use CraftCms\Cms\Gql\Directives\Directive;
use CraftCms\Cms\Gql\Directives\FormatDateTime;
use CraftCms\Cms\Gql\Directives\Markdown;
use CraftCms\Cms\Gql\Directives\Money;
use CraftCms\Cms\Gql\Directives\ParseRefs;
use CraftCms\Cms\Gql\Directives\StripTags;
use CraftCms\Cms\Gql\Directives\Transform;
use CraftCms\Cms\Gql\Directives\Trim;
use CraftCms\Cms\Gql\Events\GqlDirectivesResolving;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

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

    /** @return Collection<int, class-string<Directive>> */
    public function forSchema(?GqlSchema $schema): Collection
    {
        $scope = $schema === null ? [] : $schema->scope;

        return $this->resolveTypes(
            $this->registeredTypes()->reject(fn (string $directive) => match ($directive) {
                ParseRefs::class => ! in_array('directive:parseRefs', $scope, true),
                Transform::class => ! in_array('directive:transform', $scope, true),
                default => false,
            }),
        );
    }

    #[\Override]
    protected function resolve(Collection $types): Collection
    {
        event($event = new GqlDirectivesResolving($types->all()));

        return collect($event->directives);
    }
}
