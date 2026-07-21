<?php

declare(strict_types=1);

use CraftCms\Cms\Address\Elements\Address;
use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Blade\BladeRenderer;
use CraftCms\Cms\Dashboard\Widgets\CraftSupport;
use CraftCms\Cms\Dashboard\Widgets\Feed;
use CraftCms\Cms\Dashboard\Widgets\MyDrafts;
use CraftCms\Cms\Dashboard\Widgets\NewUsers;
use CraftCms\Cms\Dashboard\Widgets\QuickPost;
use CraftCms\Cms\Dashboard\Widgets\RecentEntries;
use CraftCms\Cms\Dashboard\Widgets\Updates as UpdatesWidget;
use CraftCms\Cms\Dashboard\Widgets\Widget;
use CraftCms\Cms\Dashboard\WidgetTypeRegistry;
use CraftCms\Cms\Element\Element;
use CraftCms\Cms\Element\ElementTypeRegistry;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Field\Addresses;
use CraftCms\Cms\Field\Assets;
use CraftCms\Cms\Field\ButtonGroup;
use CraftCms\Cms\Field\Checkboxes;
use CraftCms\Cms\Field\Color;
use CraftCms\Cms\Field\ContentBlock;
use CraftCms\Cms\Field\Country;
use CraftCms\Cms\Field\Date;
use CraftCms\Cms\Field\Dropdown;
use CraftCms\Cms\Field\Email;
use CraftCms\Cms\Field\Entries;
use CraftCms\Cms\Field\Events\FieldTypesResolving;
use CraftCms\Cms\Field\Field;
use CraftCms\Cms\Field\FieldTypeRegistry;
use CraftCms\Cms\Field\Icon;
use CraftCms\Cms\Field\Json;
use CraftCms\Cms\Field\Lightswitch;
use CraftCms\Cms\Field\Link;
use CraftCms\Cms\Field\LinkTypeRegistry;
use CraftCms\Cms\Field\LinkTypes\Asset as LinkAsset;
use CraftCms\Cms\Field\LinkTypes\BaseLinkType;
use CraftCms\Cms\Field\LinkTypes\Email as LinkEmail;
use CraftCms\Cms\Field\LinkTypes\Entry as LinkEntry;
use CraftCms\Cms\Field\LinkTypes\Phone;
use CraftCms\Cms\Field\LinkTypes\Sms;
use CraftCms\Cms\Field\LinkTypes\Url;
use CraftCms\Cms\Field\Markdown;
use CraftCms\Cms\Field\Matrix;
use CraftCms\Cms\Field\Money;
use CraftCms\Cms\Field\MultiSelect;
use CraftCms\Cms\Field\Number;
use CraftCms\Cms\Field\PlainText;
use CraftCms\Cms\Field\RadioButtons;
use CraftCms\Cms\Field\Range;
use CraftCms\Cms\Field\Table;
use CraftCms\Cms\Field\Time;
use CraftCms\Cms\Field\Users;
use CraftCms\Cms\Filesystem\Contracts\FsInterface;
use CraftCms\Cms\Filesystem\Filesystems\Local;
use CraftCms\Cms\Filesystem\FilesystemTypeRegistry;
use CraftCms\Cms\Gql\Directives\Directive;
use CraftCms\Cms\Gql\Directives\FormatDateTime;
use CraftCms\Cms\Gql\Directives\Markdown as GqlMarkdown;
use CraftCms\Cms\Gql\Directives\Money as GqlMoney;
use CraftCms\Cms\Gql\Directives\ParseRefs;
use CraftCms\Cms\Gql\Directives\StripTags;
use CraftCms\Cms\Gql\Directives\Transform;
use CraftCms\Cms\Gql\Directives\Trim;
use CraftCms\Cms\Gql\GqlDirectiveRegistry;
use CraftCms\Cms\Image\Contracts\ImageTransformerInterface;
use CraftCms\Cms\Image\ImageTransformer;
use CraftCms\Cms\Image\ImageTransformerRegistry;
use CraftCms\Cms\Support\Facades\Volumes;
use CraftCms\Cms\Twig\TwigRenderer;
use CraftCms\Cms\User\Elements\User;
use CraftCms\Cms\Utility\Utilities\AssetIndexes;
use CraftCms\Cms\Utility\Utilities\ClearCaches;
use CraftCms\Cms\Utility\Utilities\DbBackup;
use CraftCms\Cms\Utility\Utilities\DeprecationErrors;
use CraftCms\Cms\Utility\Utilities\FindAndReplace;
use CraftCms\Cms\Utility\Utilities\Migrations;
use CraftCms\Cms\Utility\Utilities\PhpInfo;
use CraftCms\Cms\Utility\Utilities\ProjectConfig;
use CraftCms\Cms\Utility\Utilities\QueueManager;
use CraftCms\Cms\Utility\Utilities\SystemMessages;
use CraftCms\Cms\Utility\Utilities\SystemReport;
use CraftCms\Cms\Utility\Utilities\Updates;
use CraftCms\Cms\Utility\Utility;
use CraftCms\Cms\Utility\UtilityTypeRegistry;
use CraftCms\Cms\View\CacheCollectors\DependencyCollector;
use CraftCms\Cms\View\CacheCollectors\ResourceCollector;
use CraftCms\Cms\View\Contracts\CacheCollectorInterface;
use CraftCms\Cms\View\Contracts\TemplateRendererInterface;
use CraftCms\Cms\View\TemplateCacheCollectorRegistry;
use CraftCms\Cms\View\TemplateRendererRegistry;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Volumes::shouldReceive('getAllVolumes')->andReturn(collect([new stdClass]));
});

it('contains its built-in types in order', function (string $registry, array $expected) {
    expect(app($registry)->types()->all())->toBe($expected);
})->with([
    'fields' => [FieldTypeRegistry::class, [
        Addresses::class,
        Assets::class,
        ButtonGroup::class,
        Checkboxes::class,
        Color::class,
        ContentBlock::class,
        Country::class,
        Date::class,
        Dropdown::class,
        Email::class,
        Entries::class,
        Icon::class,
        Json::class,
        Lightswitch::class,
        Link::class,
        Markdown::class,
        Matrix::class,
        Money::class,
        MultiSelect::class,
        Number::class,
        PlainText::class,
        RadioButtons::class,
        Range::class,
        Table::class,
        Time::class,
        Users::class,
    ]],
    'elements' => [ElementTypeRegistry::class, [
        Address::class,
        Asset::class,
        Entry::class,
        User::class,
    ]],
    'widgets' => [WidgetTypeRegistry::class, [
        Feed::class,
        CraftSupport::class,
        NewUsers::class,
        QuickPost::class,
        RecentEntries::class,
        MyDrafts::class,
        UpdatesWidget::class,
    ]],
    'utilities' => [UtilityTypeRegistry::class, [
        Updates::class,
        SystemReport::class,
        ProjectConfig::class,
        PhpInfo::class,
        SystemMessages::class,
        AssetIndexes::class,
        QueueManager::class,
        ClearCaches::class,
        DeprecationErrors::class,
        DbBackup::class,
        FindAndReplace::class,
        Migrations::class,
    ]],
    'filesystems' => [FilesystemTypeRegistry::class, [
        Local::class,
    ]],
    'image transformers' => [ImageTransformerRegistry::class, [
        ImageTransformer::class,
    ]],
    'template renderers' => [TemplateRendererRegistry::class, [
        TwigRenderer::class,
        BladeRenderer::class,
    ]],
    'link types' => [LinkTypeRegistry::class, [
        LinkAsset::class,
        LinkEmail::class,
        LinkEntry::class,
        Phone::class,
        Sms::class,
        Url::class,
    ]],
    'template cache collectors' => [TemplateCacheCollectorRegistry::class, [
        DependencyCollector::class,
        ResourceCollector::class,
    ]],
    'gql directives' => [GqlDirectiveRegistry::class, [
        FormatDateTime::class,
        GqlMarkdown::class,
        GqlMoney::class,
        StripTags::class,
        Trim::class,
        ParseRefs::class,
        Transform::class,
    ]],
]);

it('registers types once in first-registration order', function (string $registry, string $first, string $second) {
    $registry = app($registry);

    $registry->register($first, $second, $first);

    expect($registry->types()->intersect([$first, $second])->values()->all())
        ->toBe([$first, $second]);
})->with([
    'fields' => [FieldTypeRegistry::class, RegistryFieldType::class, AnotherRegistryFieldType::class],
    'elements' => [ElementTypeRegistry::class, RegistryElementType::class, AnotherRegistryElementType::class],
    'widgets' => [WidgetTypeRegistry::class, RegistryWidgetType::class, AnotherRegistryWidgetType::class],
    'utilities' => [UtilityTypeRegistry::class, RegistryUtilityType::class, AnotherRegistryUtilityType::class],
    'filesystems' => [FilesystemTypeRegistry::class, RegistryFilesystemType::class, AnotherRegistryFilesystemType::class],
    'image transformers' => [ImageTransformerRegistry::class, RegistryImageTransformer::class, AnotherRegistryImageTransformer::class],
    'template renderers' => [TemplateRendererRegistry::class, RegistryTemplateRenderer::class, AnotherRegistryTemplateRenderer::class],
    'link types' => [LinkTypeRegistry::class, RegistryLinkType::class, AnotherRegistryLinkType::class],
    'template cache collectors' => [TemplateCacheCollectorRegistry::class, RegistryTemplateCacheCollector::class, AnotherRegistryTemplateCacheCollector::class],
    'gql directives' => [GqlDirectiveRegistry::class, RegistryGqlDirective::class, AnotherRegistryGqlDirective::class],
]);

it('removes registered types idempotently', function (string $registry, string $first, string $second) {
    $registry = app($registry);
    $initialTypes = $registry->types();

    $registry->register($first, $second);
    $registry->remove($first);

    expect($registry->types())->not()->toContain($first)
        ->and($registry->types())->toContain($second);

    $registry->remove($second, $first);
    $registry->remove($second);

    expect($registry->types()->all())->toBe($initialTypes->all());
})->with([
    'fields' => [FieldTypeRegistry::class, RegistryFieldType::class, AnotherRegistryFieldType::class],
    'elements' => [ElementTypeRegistry::class, RegistryElementType::class, AnotherRegistryElementType::class],
    'widgets' => [WidgetTypeRegistry::class, RegistryWidgetType::class, AnotherRegistryWidgetType::class],
    'utilities' => [UtilityTypeRegistry::class, RegistryUtilityType::class, AnotherRegistryUtilityType::class],
    'filesystems' => [FilesystemTypeRegistry::class, RegistryFilesystemType::class, AnotherRegistryFilesystemType::class],
    'image transformers' => [ImageTransformerRegistry::class, RegistryImageTransformer::class, AnotherRegistryImageTransformer::class],
    'template renderers' => [TemplateRendererRegistry::class, RegistryTemplateRenderer::class, AnotherRegistryTemplateRenderer::class],
    'link types' => [LinkTypeRegistry::class, RegistryLinkType::class, AnotherRegistryLinkType::class],
    'template cache collectors' => [TemplateCacheCollectorRegistry::class, RegistryTemplateCacheCollector::class, AnotherRegistryTemplateCacheCollector::class],
    'gql directives' => [GqlDirectiveRegistry::class, RegistryGqlDirective::class, AnotherRegistryGqlDirective::class],
]);

it('rejects removing required types', function (string $registry, string $type) {
    $registry = app($registry);

    expect(fn () => $registry->remove($type))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'URL link type' => [LinkTypeRegistry::class, Url::class],
    'dependency collector' => [TemplateCacheCollectorRegistry::class, DependencyCollector::class],
    'resource collector' => [TemplateCacheCollectorRegistry::class, ResourceCollector::class],
]);

it('rejects types that do not satisfy the registry contract', function (string $registry) {
    expect(fn () => app($registry)->register(stdClass::class))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'fields' => FieldTypeRegistry::class,
    'elements' => ElementTypeRegistry::class,
    'widgets' => WidgetTypeRegistry::class,
    'utilities' => UtilityTypeRegistry::class,
    'filesystems' => FilesystemTypeRegistry::class,
    'image transformers' => ImageTransformerRegistry::class,
    'template renderers' => TemplateRendererRegistry::class,
    'link types' => LinkTypeRegistry::class,
    'template cache collectors' => TemplateCacheCollectorRegistry::class,
    'gql directives' => GqlDirectiveRegistry::class,
]);

it('does not partially register a rejected batch', function () {
    $registry = app(FieldTypeRegistry::class);

    expect(fn () => $registry->register(RegistryFieldType::class, stdClass::class))
        ->toThrow(InvalidArgumentException::class)
        ->and($registry->types())->not()->toContain(RegistryFieldType::class);
});

it('ignores removal types that do not satisfy the registry contract', function () {
    $registry = app(FieldTypeRegistry::class);
    $types = $registry->types()->all();

    $registry->remove(stdClass::class);

    expect($registry->types()->all())->toBe($types);
});

it('returns snapshots that cannot mutate stored types', function (string $registryClass, string $type) {
    $registry = app($registryClass);
    $snapshot = $registry->types();

    $snapshot->push($type);

    expect($registry->types())->not()->toContain($type);
})->with([
    'fields' => [FieldTypeRegistry::class, RegistryFieldType::class],
    'elements' => [ElementTypeRegistry::class, RegistryElementType::class],
    'widgets' => [WidgetTypeRegistry::class, RegistryWidgetType::class],
    'utilities' => [UtilityTypeRegistry::class, RegistryUtilityType::class],
    'filesystems' => [FilesystemTypeRegistry::class, RegistryFilesystemType::class],
    'image transformers' => [ImageTransformerRegistry::class, RegistryImageTransformer::class],
    'template renderers' => [TemplateRendererRegistry::class, RegistryTemplateRenderer::class],
    'link types' => [LinkTypeRegistry::class, RegistryLinkType::class],
    'template cache collectors' => [TemplateCacheCollectorRegistry::class, RegistryTemplateCacheCollector::class],
    'gql directives' => [GqlDirectiveRegistry::class, RegistryGqlDirective::class],
]);

it('allows resolving listeners to inspect the current registry snapshot without redispatching', function () {
    $registry = app(FieldTypeRegistry::class);
    $registry->register(RegistryFieldType::class);

    $calls = 0;
    $typesSeenDuringResolution = collect();

    Event::listen(FieldTypesResolving::class, function () use ($registry, &$calls, &$typesSeenDuringResolution) {
        $calls++;
        $typesSeenDuringResolution = $registry->types();
    });

    expect($registry->types())->toContain(RegistryFieldType::class)
        ->and($typesSeenDuringResolution)->toContain(RegistryFieldType::class)
        ->and($calls)->toBe(1);
});

it('does not instantiate registered types', function (string $registryClass, string $type) {
    $type::$instances = 0;

    app($registryClass)->register($type);

    expect($type::$instances)->toBe(0);
})->with([
    'fields' => [FieldTypeRegistry::class, NonInstantiatingFieldType::class],
    'elements' => [ElementTypeRegistry::class, NonInstantiatingElementType::class],
    'widgets' => [WidgetTypeRegistry::class, NonInstantiatingWidgetType::class],
    'utilities' => [UtilityTypeRegistry::class, RegistryUtilityType::class],
    'filesystems' => [FilesystemTypeRegistry::class, NonInstantiatingFilesystemType::class],
    'image transformers' => [ImageTransformerRegistry::class, NonInstantiatingImageTransformer::class],
    'template renderers' => [TemplateRendererRegistry::class, NonInstantiatingTemplateRenderer::class],
    'link types' => [LinkTypeRegistry::class, NonInstantiatingLinkType::class],
    'template cache collectors' => [TemplateCacheCollectorRegistry::class, NonInstantiatingTemplateCacheCollector::class],
    'gql directives' => [GqlDirectiveRegistry::class, NonInstantiatingGqlDirective::class],
]);

abstract class RegistryFieldType extends Field {}

abstract class AnotherRegistryFieldType extends Field {}

abstract class RegistryElementType extends Element {}

abstract class AnotherRegistryElementType extends Element {}

abstract class RegistryWidgetType extends Widget {}

abstract class AnotherRegistryWidgetType extends Widget {}

class RegistryUtilityType extends Utility
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }

    public static function displayName(): string
    {
        return 'Registry utility';
    }

    public static function id(): string
    {
        return 'registry-utility';
    }

    public static function contentHtml(): string
    {
        return '';
    }
}

class AnotherRegistryUtilityType extends RegistryUtilityType
{
    #[Override]
    public static function id(): string
    {
        return 'another-registry-utility';
    }
}

abstract class RegistryFilesystemType extends Local implements FsInterface {}

abstract class AnotherRegistryFilesystemType extends Local implements FsInterface {}

abstract class RegistryImageTransformer implements ImageTransformerInterface {}

abstract class AnotherRegistryImageTransformer implements ImageTransformerInterface {}

abstract class RegistryTemplateRenderer implements TemplateRendererInterface {}

abstract class AnotherRegistryTemplateRenderer implements TemplateRendererInterface {}

abstract class RegistryLinkType extends BaseLinkType {}

abstract class AnotherRegistryLinkType extends BaseLinkType {}

abstract class RegistryTemplateCacheCollector implements CacheCollectorInterface {}

abstract class AnotherRegistryTemplateCacheCollector implements CacheCollectorInterface {}

abstract class RegistryGqlDirective extends Directive {}

abstract class AnotherRegistryGqlDirective extends Directive {}

class NonInstantiatingFieldType extends Field
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}

class NonInstantiatingElementType extends Element
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}

class NonInstantiatingWidgetType extends Widget
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}

class NonInstantiatingFilesystemType extends Local
{
    public static int $instances = 0;

    public function __construct($config = [])
    {
        self::$instances++;

        parent::__construct($config);
    }
}

abstract class NonInstantiatingImageTransformer implements ImageTransformerInterface
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}

abstract class NonInstantiatingTemplateRenderer implements TemplateRendererInterface
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}

abstract class NonInstantiatingLinkType extends BaseLinkType
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}

abstract class NonInstantiatingTemplateCacheCollector implements CacheCollectorInterface
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}

abstract class NonInstantiatingGqlDirective extends Directive
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }
}
