<?php

declare(strict_types=1);

namespace CraftCms\Cms\Gql;

use CraftCms\Cms\Gql\Contracts\ArgumentHandlerInterface;
use CraftCms\Cms\Gql\Events\GqlArgumentHandlersResolving;
use CraftCms\Cms\Gql\Handlers\RelatedAssets;
use CraftCms\Cms\Gql\Handlers\RelatedEntries;
use CraftCms\Cms\Gql\Handlers\RelatedUsers;
use CraftCms\Cms\Gql\Handlers\Site;
use CraftCms\Cms\Gql\Handlers\SiteId;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;
use InvalidArgumentException;

#[Singleton]
class GqlArgumentHandlerRegistry
{
    /** @var array<string, class-string<ArgumentHandlerInterface>> */
    private array $handlers = [];

    /** @var array<string, class-string<ArgumentHandlerInterface>|ArgumentHandlerInterface>|null */
    private ?array $resolvingHandlers = null;

    public function __construct()
    {
        $this->register('relatedToEntries', RelatedEntries::class);
        $this->register('relatedToAssets', RelatedAssets::class);
        $this->register('relatedToUsers', RelatedUsers::class);
        $this->register('site', Site::class);
        $this->register('siteId', SiteId::class);
    }

    /** @param class-string<ArgumentHandlerInterface> $handler */
    public function register(string $argumentName, string $handler): void
    {
        $this->validateName($argumentName);
        $this->validateHandler($handler);

        $this->handlers[$argumentName] = $handler;
    }

    public function remove(string ...$argumentNames): void
    {
        foreach ($argumentNames as $argumentName) {
            $this->validateName($argumentName);
        }

        foreach ($argumentNames as $argumentName) {
            unset($this->handlers[$argumentName]);
        }
    }

    /** @return Collection<string, class-string<ArgumentHandlerInterface>|ArgumentHandlerInterface> */
    public function handlers(): Collection
    {
        if ($this->resolvingHandlers !== null) {
            return new Collection($this->resolvingHandlers);
        }

        $this->resolvingHandlers = $this->handlers;

        try {
            event($event = new GqlArgumentHandlersResolving($this->handlers));

            return new Collection($event->handlers);
        } finally {
            $this->resolvingHandlers = null;
        }
    }

    private function validateName(string $argumentName): void
    {
        if ($argumentName === '') {
            throw new InvalidArgumentException('Argument handler names cannot be empty.');
        }
    }

    /** @param class-string<ArgumentHandlerInterface> $handler */
    private function validateHandler(string $handler): void
    {
        if (! is_a($handler, ArgumentHandlerInterface::class, true)) {
            throw new InvalidArgumentException(sprintf('Argument handler [%s] must implement [%s].', $handler, ArgumentHandlerInterface::class));
        }
    }
}
