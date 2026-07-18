<?php

declare(strict_types=1);

namespace CraftCms\Cms\View;

use CraftCms\Cms\Blade\BladeRenderer;
use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Twig\TwigRenderer;
use CraftCms\Cms\View\Contracts\TemplateRendererInterface;
use Illuminate\Container\Attributes\Singleton;

/** @extends TypeRegistry<TemplateRendererInterface> */
#[Singleton]
class TemplateRendererRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(TemplateRendererInterface::class, [
            TwigRenderer::class,
            BladeRenderer::class,
        ]);
    }
}
