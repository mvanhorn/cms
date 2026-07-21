<?php

declare(strict_types=1);

use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Gql\ArgumentManager;
use CraftCms\Cms\Gql\Contracts\ArgumentHandlerInterface;
use CraftCms\Cms\Gql\Events\GqlArgumentHandlersResolving;
use CraftCms\Cms\Gql\GqlArgumentHandlerRegistry;
use CraftCms\Cms\Gql\Handlers\RelatedAssets;
use CraftCms\Cms\Gql\Handlers\RelatedEntries;
use Illuminate\Support\Facades\Event;

it('applies compatibility-event changes without mutating registered handlers', function () {
    $registry = app(GqlArgumentHandlerRegistry::class);
    $registry->register('initial', MultiplyArgumentHandler::class);

    $registeredHandlerWasVisible = false;

    Event::listen(GqlArgumentHandlersResolving::class, function (GqlArgumentHandlersResolving $event) use (&$registeredHandlerWasVisible) {
        $registeredHandlerWasVisible = $event->handlers['initial'] === MultiplyArgumentHandler::class;
        $event->handlers['initial'] = new ReplaceArgumentHandler;
    });

    expect($registry->handlers()->get('initial'))->toBeInstanceOf(ReplaceArgumentHandler::class)
        ->and(new ArgumentManager()->prepareArguments([
            'initial' => 5,
            'multiplier' => 2,
        ]))->toBe([
            'initial' => 5,
            'multiplier' => 2,
            'result' => 99,
        ])->and($registeredHandlerWasVisible)->toBeTrue();

    Event::forget(GqlArgumentHandlersResolving::class);

    expect(new ArgumentManager()->prepareArguments([
        'initial' => 5,
        'multiplier' => 2,
    ]))->toBe([
        'initial' => 5,
        'multiplier' => 2,
        'result' => 10,
    ])->and($registry->handlers()->get('initial'))->toBe(MultiplyArgumentHandler::class);
});

it('prepares relation arguments with the registered handlers', function () {
    $argumentManager = new ArgumentManager;

    $relatedAssets = new class extends RelatedAssets
    {
        protected function getIds(string $elementType, array $criteriaList = []): array
        {
            expect($elementType)->toBe(Asset::class);

            return [[1, 2]];
        }
    };
    $relatedEntries = new class extends RelatedEntries
    {
        protected function getIds(string $elementType, array $criteriaList = []): array
        {
            expect($elementType)->toBe(Entry::class);

            return [[3], [4]];
        }
    };

    $relatedAssets->setArgumentManager($argumentManager);
    $relatedEntries->setArgumentManager($argumentManager);

    $argumentManager->setHandler('relatedToAssets', $relatedAssets);
    $argumentManager->setHandler('relatedToEntries', $relatedEntries);

    expect($argumentManager->prepareArguments([
        'relatedToAssets' => [['id' => 1]],
        'relatedToEntries' => [['id' => 2]],
    ]))->toBe([
        'relatedTo' => [
            'and',
            ['element' => [3]],
            ['element' => [4]],
            ['element' => [1, 2]],
        ],
    ]);
});

class MultiplyArgumentHandler implements ArgumentHandlerInterface
{
    public function handleArgumentCollection(array $argumentList = []): array
    {
        $argumentList['result'] = $argumentList['initial'] * $argumentList['multiplier'];

        return $argumentList;
    }

    public function setArgumentManager(ArgumentManager $argumentManager): void {}
}

class ReplaceArgumentHandler implements ArgumentHandlerInterface
{
    public function handleArgumentCollection(array $argumentList = []): array
    {
        $argumentList['result'] = 99;

        return $argumentList;
    }

    public function setArgumentManager(ArgumentManager $argumentManager): void {}
}
