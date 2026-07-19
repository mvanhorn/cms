<?php

declare(strict_types=1);

namespace CraftCms\Cms\Gql\Events;

use CraftCms\Cms\Gql\Directives\Directive;

/**
 * @event GqlDirectivesResolving The event that is triggered when registering GraphQL directives.
 */
class GqlDirectivesResolving
{
    public function __construct(
        /** @var array<int, class-string<Directive>> */
        public array $directives,
    ) {}
}
