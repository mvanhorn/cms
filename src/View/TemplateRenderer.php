<?php

declare(strict_types=1);

namespace CraftCms\Cms\View;

use CraftCms\Cms\Twig\Exceptions\TemplateLoaderException;
use CraftCms\Cms\View\Contracts\TemplateRendererInterface;
use CraftCms\Cms\View\Events\TemplateRenderersResolving;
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
        if (isset($this->renderers)) {
            return $this->renderers;
        }

        event($event = new TemplateRenderersResolving($this->templateRendererRegistry->all()->all()));

        return $this->renderers = collect($event->renderers)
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
