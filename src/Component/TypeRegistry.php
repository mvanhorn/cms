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
     */
    protected function __construct(
        private readonly string $contract,
        array $types,
    ) {
        $this->register(...$types);
    }

    /**
     * @param  class-string<T>  ...$types
     */
    public function register(string ...$types): void
    {
        foreach ($types as $type) {
            if (! is_a($type, $this->contract, true)) {
                throw new InvalidArgumentException("Type [$type] must implement or extend [$this->contract].");
            }

            $this->types[$type] = $type;
        }
    }

    /**
     * @return Collection<int, class-string<T>>
     */
    public function all(): Collection
    {
        return new Collection(array_values($this->types));
    }
}
