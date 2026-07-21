<?php

declare(strict_types=1);

namespace CraftCms\Cms\View;

use CraftCms\Cms\View\Events\CpTemplateRootsResolving;
use CraftCms\Cms\View\Events\SiteTemplateRootsResolving;
use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class TemplateRootRegistry
{
    /** @var array<string, array<string, array<string, string>>> */
    private array $roots = [];

    /** @var array<string, array<string, string|string[]>> */
    private array $resolvingRoots = [];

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
    public function roots(TemplateMode $mode): array
    {
        if (isset($this->resolvingRoots[$mode->value])) {
            return $this->normalize($this->resolvingRoots[$mode->value]);
        }

        $event = match ($mode) {
            TemplateMode::Cp => new CpTemplateRootsResolving,
            TemplateMode::Site => new SiteTemplateRootsResolving,
        };

        $event->roots = array_map(array_values(...), $this->roots[$mode->value] ?? []);
        $this->resolvingRoots[$mode->value] = $event->roots;

        try {
            event($event);

            return $this->normalize($event->roots);
        } finally {
            unset($this->resolvingRoots[$mode->value]);
        }
    }

    /**
     * @param  array<string, string|string[]>  $roots
     * @return array<string, list<string>>
     */
    private function normalize(array $roots): array
    {
        $templateRoots = [];

        foreach ($roots as $templatePath => $dir) {
            $templatePath = strtolower(trim($templatePath, '/'));
            $templateRoots[$templatePath] ??= [];

            array_push($templateRoots[$templatePath], ...(array) $dir);
        }

        krsort($templateRoots, SORT_STRING);

        return $templateRoots;
    }
}
