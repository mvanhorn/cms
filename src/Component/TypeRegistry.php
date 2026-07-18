<?php

declare(strict_types=1);

namespace CraftCms\Cms\Component;

use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * @template T of object
 *
 * @internal
 */
abstract class TypeRegistry
{
    /** @var array<class-string<T>, class-string<T>> */
    private array $types = [];

    /**
     * @param  class-string<T>  $contract
     * @param  list<class-string<T>>  $types
     * @param  list<class-string<T>>  $protectedTypes
     */
    protected function __construct(
        private readonly string $contract,
        array $types,
        private readonly array $protectedTypes = [],
    ) {
        $this->register(...$types);
    }

    /**
     * @param  class-string<T>  ...$types
     */
    public function register(string ...$types): void
    {
        foreach ($types as $type) {
            $this->validate($type);

            $this->types[$type] = $type;
        }
    }

    /**
     * @param  class-string  ...$types
     */
    public function remove(string ...$types): void
    {
        foreach ($types as $type) {
            $this->ensureRemovable($type);
        }

        foreach ($types as $type) {
            unset($this->types[$type]);
        }
    }

    /**
     * @return Collection<int, class-string<T>>
     */
    public function all(): Collection
    {
        return new Collection(array_values($this->types));
    }

    /** @param class-string<T> $type */
    private function validate(string $type): void
    {
        if (! is_a($type, $this->contract, true)) {
            throw new InvalidArgumentException("Type [$type] must implement or extend [$this->contract].");
        }
    }

    /** @param class-string $type */
    private function ensureRemovable(string $type): void
    {
        if (in_array($type, $this->protectedTypes, true)) {
            throw new InvalidArgumentException("Type [$type] cannot be removed.");
        }
    }
}
