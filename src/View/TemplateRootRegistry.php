<?php

declare(strict_types=1);

namespace CraftCms\Cms\View;

use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class TemplateRootRegistry
{
    /** @var array<string, array<string, array<string, string>>> */
    private array $roots = [];

    public function register(TemplateMode $mode, string $namespace, string ...$paths): void
    {
        foreach ($paths as $path) {
            $this->roots[$mode->value][$namespace][$path] = $path;
        }
    }

    public function remove(TemplateMode $mode, string ...$namespaces): void
    {
        foreach ($namespaces as $namespace) {
            unset($this->roots[$mode->value][$namespace]);
        }
    }

    /** @return array<string, list<string>> */
    public function all(TemplateMode $mode): array
    {
        return array_map(array_values(...), $this->roots[$mode->value] ?? []);
    }
}
