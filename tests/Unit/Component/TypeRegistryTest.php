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
use CraftCms\Cms\Field\Field;
use CraftCms\Cms\Field\FieldTypeRegistry;
use CraftCms\Cms\Field\Icon;
use CraftCms\Cms\Field\Json;
use CraftCms\Cms\Field\Lightswitch;
use CraftCms\Cms\Field\Link;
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
use CraftCms\Cms\Image\Contracts\ImageTransformerInterface;
use CraftCms\Cms\Image\ImageTransformer;
use CraftCms\Cms\Image\ImageTransformerRegistry;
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
use CraftCms\Cms\View\Contracts\TemplateRendererInterface;
use CraftCms\Cms\View\TemplateRendererRegistry;

it('contains its built-in types in order', function (string $registry, array $expected) {
    expect(app($registry)->all()->all())->toBe($expected);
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
]);

it('registers types once in first-registration order', function (string $registry, string $first, string $second) {
    $registry = app($registry);
    $initialTypes = $registry->all()->all();

    $registry->register($first, $second, $first);

    expect($registry->all()->all())->toBe([...$initialTypes, $first, $second]);
})->with([
    'fields' => [FieldTypeRegistry::class, RegistryFieldType::class, AnotherRegistryFieldType::class],
    'elements' => [ElementTypeRegistry::class, RegistryElementType::class, AnotherRegistryElementType::class],
    'widgets' => [WidgetTypeRegistry::class, RegistryWidgetType::class, AnotherRegistryWidgetType::class],
    'utilities' => [UtilityTypeRegistry::class, RegistryUtilityType::class, AnotherRegistryUtilityType::class],
    'filesystems' => [FilesystemTypeRegistry::class, RegistryFilesystemType::class, AnotherRegistryFilesystemType::class],
    'image transformers' => [ImageTransformerRegistry::class, RegistryImageTransformer::class, AnotherRegistryImageTransformer::class],
    'template renderers' => [TemplateRendererRegistry::class, RegistryTemplateRenderer::class, AnotherRegistryTemplateRenderer::class],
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
]);

it('returns snapshots that cannot mutate stored types', function (string $registryClass, string $type) {
    $registry = app($registryClass);
    $snapshot = $registry->all();

    $snapshot->push($type);

    expect($registry->all())->not()->toContain($type);
})->with([
    'fields' => [FieldTypeRegistry::class, RegistryFieldType::class],
    'elements' => [ElementTypeRegistry::class, RegistryElementType::class],
    'widgets' => [WidgetTypeRegistry::class, RegistryWidgetType::class],
    'utilities' => [UtilityTypeRegistry::class, RegistryUtilityType::class],
    'filesystems' => [FilesystemTypeRegistry::class, RegistryFilesystemType::class],
    'image transformers' => [ImageTransformerRegistry::class, RegistryImageTransformer::class],
    'template renderers' => [TemplateRendererRegistry::class, RegistryTemplateRenderer::class],
]);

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

abstract class AnotherRegistryUtilityType extends Utility {}

abstract class RegistryFilesystemType extends Local implements FsInterface {}

abstract class AnotherRegistryFilesystemType extends Local implements FsInterface {}

abstract class RegistryImageTransformer implements ImageTransformerInterface {}

abstract class AnotherRegistryImageTransformer implements ImageTransformerInterface {}

abstract class RegistryTemplateRenderer implements TemplateRendererInterface {}

abstract class AnotherRegistryTemplateRenderer implements TemplateRendererInterface {}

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
