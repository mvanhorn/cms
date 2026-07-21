<?php

declare(strict_types=1);

namespace CraftCms\Cms\View;

use CraftCms\Cms\Twig\Exceptions\TemplateLoaderException;
use CraftCms\Cms\View\Contracts\TemplateRendererInterface;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

use function CraftCms\Cms\t;

#[Scoped]
class TemplateRenderer
{
    /** @var ?Collection<TemplateRendererInterface> */
    private ?Collection $renderers = null;

    public function __construct(
        private readonly TemplateResolver $templateResolver,
        private readonly TemplateRendererRegistry $templateRendererRegistry,
    ) {}

    /**
     * @return Collection<TemplateRendererInterface>
     */
    private function renderers(): Collection
    {
        return $this->renderers ?? $this->renderers = $this->templateRendererRegistry->types()
            ->map(fn (string $renderer) => app($renderer));
    }

    private function rendererForFile(string $file): TemplateRendererInterface
    {
        return $this->renderers()->first(fn (TemplateRendererInterface $renderer) => $renderer->supports($file))
            ?? $this->renderers()->first();
    }

    public function renderTemplate(
        string $template,
        array $variables = [],
        ?TemplateMode $templateMode = null,
        bool $publicOnly = false,
    ): string {
        $resolvedTemplate = $this->templateResolver->resolve($template, $templateMode, $publicOnly);

        if ($resolvedTemplate === false) {
            throw new TemplateLoaderException($template, t('Unable to find the template “{template}”.', ['template' => $template]));
        }

        return $this->rendererForFile($resolvedTemplate)->renderTemplate($template, $variables, $templateMode, $resolvedTemplate);
    }

    public function renderPageTemplate(
        string $template,
        array $variables = [],
        ?TemplateMode $templateMode = null,
        bool $publicOnly = false,
    ): string {
        $resolvedTemplate = $this->templateResolver->resolve($template, $templateMode, $publicOnly);

        if ($resolvedTemplate === false) {
            throw new TemplateLoaderException($template, t('Unable to find the template “{template}”.', ['template' => $template]));
        }

        return $this->rendererForFile($resolvedTemplate)->renderPageTemplate($template, $variables, $templateMode, $resolvedTemplate);
    }
}
