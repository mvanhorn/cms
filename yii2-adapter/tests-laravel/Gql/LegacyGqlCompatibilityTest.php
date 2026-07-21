<?php

declare(strict_types=1);

use craft\events\ExecuteGqlQueryEvent;
use craft\events\RegisterGqlArgumentHandlersEvent;
use craft\events\RegisterGqlDirectivesEvent;
use craft\events\RegisterGqlQueriesEvent;
use craft\gql\ArgumentManager as LegacyArgumentManager;
use craft\gql\TypeLoader as LegacyTypeLoader;
use craft\helpers\Gql as LegacyGqlHelper;
use craft\models\GqlSchema;
use craft\models\GqlToken as LegacyGqlToken;
use craft\services\Gql as LegacyGql;
use CraftCms\Cms\Cms;
use CraftCms\Cms\Gql\ArgumentManager;
use CraftCms\Cms\Gql\Contracts\ArgumentHandlerInterface;
use CraftCms\Cms\Gql\Data\GqlToken;
use CraftCms\Cms\Gql\Gql;
use CraftCms\Cms\Gql\GqlArgumentHandlerRegistry;
use CraftCms\Cms\Gql\GqlDirectiveRegistry;
use CraftCms\Cms\Gql\GqlEntityRegistry;
use CraftCms\Cms\Tests\TestCase;
use CraftCms\Cms\Tests\TestClasses\Gql\MockDirective;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use yii\base\Event;

uses(TestCase::class);

beforeEach(function() {
    app(Gql::class)->flushCaches();
    app(Gql::class)->setActiveSchema(new GqlSchema());
    Cms::config()->enableGraphqlCaching = false;
});

it('bridges legacy query registration listeners', function() {
    $handler = function(RegisterGqlQueriesEvent $event) {
        $event->queries['legacyMockQuery'] = [
            'type' => Type::string(),
            'args' => [],
            'resolve' => static fn() => 'legacy',
        ];
    };

    Event::on(LegacyGql::class, LegacyGql::EVENT_REGISTER_GQL_QUERIES, $handler);

    try {
        $queries = app(Gql::class)->getSchemaDef()->getQueryType()->getFields();

        expect($queries)->toHaveKey('legacyMockQuery');
    } finally {
        Event::off(LegacyGql::class, LegacyGql::EVENT_REGISTER_GQL_QUERIES, $handler);
    }
});

it('exposes registered directives to legacy replacement listeners without changing the registry', function() {
    app(GqlDirectiveRegistry::class)->register(AdapterGqlDirective::class);

    $registeredDirectiveWasVisible = false;
    $handler = function(RegisterGqlDirectivesEvent $event) use (&$registeredDirectiveWasVisible) {
        $registeredDirectiveWasVisible = in_array(AdapterGqlDirective::class, $event->directives, true);
        $event->directives = [];
    };

    Event::on(LegacyGql::class, LegacyGql::EVENT_REGISTER_GQL_DIRECTIVES, $handler);

    try {
        expect(app(GqlDirectiveRegistry::class)->forSchema(new GqlSchema()))->not()->toContain(AdapterGqlDirective::class)
            ->and(app(Gql::class)->getSchemaDef()->getDirective(AdapterGqlDirective::name()))->toBeNull()
            ->and($registeredDirectiveWasVisible)->toBeTrue();
    } finally {
        Event::off(LegacyGql::class, LegacyGql::EVENT_REGISTER_GQL_DIRECTIVES, $handler);
    }

    app(Gql::class)->flushCaches();

    expect(app(Gql::class)->getSchemaDef()->getDirective(AdapterGqlDirective::name()))->not->toBeNull();
});

it('exposes registered argument handlers to legacy replacement listeners without changing the registry', function() {
    app(GqlArgumentHandlerRegistry::class)->register('adapter', AdapterArgumentHandler::class);

    $registeredHandlerWasVisible = false;
    $handler = function(RegisterGqlArgumentHandlersEvent $event) use (&$registeredHandlerWasVisible) {
        $registeredHandlerWasVisible = $event->handlers['adapter'] === AdapterArgumentHandler::class;
        $event->handlers['adapter'] = new LegacyReplacementArgumentHandler();
    };

    Event::on(LegacyArgumentManager::class, LegacyArgumentManager::EVENT_DEFINE_GQL_ARGUMENT_HANDLERS, $handler);

    try {
        expect(app(GqlArgumentHandlerRegistry::class)->handlers()->get('adapter'))->toBeInstanceOf(LegacyReplacementArgumentHandler::class)
            ->and(new LegacyArgumentManager()->prepareArguments(['adapter' => true]))->toHaveKey('handledBy', 'legacy')
            ->and($registeredHandlerWasVisible)->toBeTrue();
    } finally {
        Event::off(LegacyArgumentManager::class, LegacyArgumentManager::EVENT_DEFINE_GQL_ARGUMENT_HANDLERS, $handler);
    }

    expect(new LegacyArgumentManager()->prepareArguments(['adapter' => true]))->toHaveKey('handledBy', 'modern');
});

it('bridges legacy before-execute listeners', function() {
    $schema = app(Gql::class)->getPublicSchema();
    $handler = function(ExecuteGqlQueryEvent $event) {
        $event->result = ['data' => 'legacy override'];
    };

    Event::on(LegacyGql::class, LegacyGql::EVENT_BEFORE_EXECUTE_GQL_QUERY, $handler);

    try {
        expect(app(Gql::class)->executeQuery($schema, '{ping}'))->toBe(['data' => 'legacy override']);
    } finally {
        Event::off(LegacyGql::class, LegacyGql::EVENT_BEFORE_EXECUTE_GQL_QUERY, $handler);
    }
});

it('keeps the legacy gql helper working against the new service', function() {
    app(Gql::class)->setActiveSchema(new GqlSchema([
        'scope' => ['sections.news:read'],
    ]));

    expect(LegacyGqlHelper::canSchema('sections.news'))->toBeTrue()
        ->and(LegacyGqlHelper::isSchemaAwareOf('sections.news'))->toBeTrue();
});

it('returns gql token aliases from the legacy gql service', function() {
    $modernToken = app(Gql::class)->getPublicToken();
    $legacyToken = Craft::$app->getGql()->getPublicToken();

    expect($modernToken)->toBeInstanceOf(GqlToken::class)
        ->and($modernToken)->toBeInstanceOf(LegacyGqlToken::class)
        ->and($legacyToken)->toBeInstanceOf(LegacyGqlToken::class)
        ->and($legacyToken?->getSchema())->toBeInstanceOf(GqlSchema::class);
});

it('shares registry and loader state across modern and legacy namespaces', function() {
    GqlEntityRegistry::createEntity('SharedType', new ObjectType([
        'name' => 'SharedType',
        'fields' => [],
    ]));

    expect(LegacyTypeLoader::loadType('SharedType'))->toBeInstanceOf(ObjectType::class);
});

class AdapterGqlDirective extends MockDirective
{
    public static function name(): string
    {
        return 'adapterRegistry';
    }
}

class AdapterArgumentHandler implements ArgumentHandlerInterface
{
    public function handleArgumentCollection(array $argumentList = []): array
    {
        $argumentList['handledBy'] = 'modern';

        return $argumentList;
    }

    public function setArgumentManager(ArgumentManager $argumentManager): void
    {
    }
}

class LegacyReplacementArgumentHandler extends AdapterArgumentHandler
{
    public function handleArgumentCollection(array $argumentList = []): array
    {
        $argumentList['handledBy'] = 'legacy';

        return $argumentList;
    }
}
