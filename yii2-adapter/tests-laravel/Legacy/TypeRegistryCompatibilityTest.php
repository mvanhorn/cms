<?php

declare(strict_types=1);

use craft\base\Event as YiiEvent;
use craft\events\RegisterComponentTypesEvent;
use craft\fields\Link as LegacyLink;
use craft\services\Dashboard as LegacyDashboard;
use craft\services\Elements as LegacyElements;
use craft\services\Fields as LegacyFields;
use craft\services\Fs as LegacyFilesystems;
use craft\services\ImageTransforms as LegacyImageTransforms;
use craft\services\Utilities as LegacyUtilities;
use CraftCms\Cms\Address\Elements\Address;
use CraftCms\Cms\Dashboard\Dashboard;
use CraftCms\Cms\Dashboard\Widgets\CraftSupport;
use CraftCms\Cms\Dashboard\Widgets\Feed;
use CraftCms\Cms\Dashboard\Widgets\Widget;
use CraftCms\Cms\Dashboard\WidgetTypeRegistry;
use CraftCms\Cms\Element\Element;
use CraftCms\Cms\Element\Elements;
use CraftCms\Cms\Element\ElementTypeRegistry;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Field\Color;
use CraftCms\Cms\Field\Field;
use CraftCms\Cms\Field\Fields;
use CraftCms\Cms\Field\FieldTypeRegistry;
use CraftCms\Cms\Field\Link as CoreLink;
use CraftCms\Cms\Field\LinkTypeRegistry;
use CraftCms\Cms\Field\LinkTypes\Asset as LinkAsset;
use CraftCms\Cms\Field\LinkTypes\Url;
use CraftCms\Cms\Field\PlainText;
use CraftCms\Cms\Filesystem\Filesystems;
use CraftCms\Cms\Filesystem\Filesystems\Local;
use CraftCms\Cms\Filesystem\FilesystemTypeRegistry;
use CraftCms\Cms\Image\Contracts\ImageTransformerInterface;
use CraftCms\Cms\Image\ImageTransformer;
use CraftCms\Cms\Image\ImageTransformerRegistry;
use CraftCms\Cms\Image\ImageTransforms;
use CraftCms\Cms\Support\Facades\Volumes;
use CraftCms\Cms\Utility\Events\UtilitiesResolving;
use CraftCms\Cms\Utility\Utilities;
use CraftCms\Cms\Utility\Utilities\PhpInfo;
use CraftCms\Cms\Utility\Utilities\SystemReport;
use CraftCms\Cms\Utility\Utility;
use CraftCms\Cms\Utility\UtilityTypeRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event as LaravelEvent;

beforeEach(function() {
    Volumes::shouldReceive('getAllVolumes')->andReturn(Collection::make());
});

afterEach(function() {
    foreach ([
        LegacyElements::class => LegacyElements::EVENT_REGISTER_ELEMENT_TYPES,
        LegacyFields::class => LegacyFields::EVENT_REGISTER_FIELD_TYPES,
        LegacyDashboard::class => LegacyDashboard::EVENT_REGISTER_WIDGET_TYPES,
        LegacyUtilities::class => LegacyUtilities::EVENT_REGISTER_UTILITIES,
        LegacyFilesystems::class => LegacyFilesystems::EVENT_REGISTER_FILESYSTEM_TYPES,
        LegacyImageTransforms::class => LegacyImageTransforms::EVENT_REGISTER_IMAGE_TRANSFORMERS,
        LegacyLink::class => LegacyLink::EVENT_REGISTER_LINK_TYPES,
    ] as $class => $event) {
        YiiEvent::off($class, $event);
    }

    resetAdapterLinkTypes();
});

it('applies the legacy link type event through the registry and cached link catalog while preserving the URL type', function() {
    resetAdapterLinkTypes();
    app(LinkTypeRegistry::class)->register(AdapterRegistryLink::class);

    $eventCalls = 0;
    $modernTypeWasVisible = false;

    YiiEvent::on(LegacyLink::class, LegacyLink::EVENT_REGISTER_LINK_TYPES, function(RegisterComponentTypesEvent $event) use (&$eventCalls, &$modernTypeWasVisible) {
        $eventCalls++;
        $modernTypeWasVisible = in_array(AdapterRegistryLink::class, $event->types, true);
        $event->types = [AdapterRegistryLink::class];
    });

    $registryTypes = app(LinkTypeRegistry::class)->types();
    $types = LegacyLink::types();

    expect($registryTypes)->toContain(AdapterRegistryLink::class, Url::class)
        ->not()->toContain(LinkAsset::class)
        ->and($types)->toHaveKey('adapterRegistry', AdapterRegistryLink::class)
        ->toHaveKey('url', Url::class)
        ->not()->toHaveKeys(['asset', 'email', 'entry', 'phone', 'sms'])
        ->and(array_search(AdapterRegistryLink::class, $types, true))->toBeLessThan(array_search(Url::class, $types, true))
        ->and(LegacyLink::types())->toBe($types)
        ->and($eventCalls)->toBe(2)
        ->and($modernTypeWasVisible)->toBeTrue();

    YiiEvent::off(LegacyLink::class, LegacyLink::EVENT_REGISTER_LINK_TYPES);
    resetAdapterLinkTypes();

    expect(LegacyLink::types())->toHaveKey('adapterRegistry', AdapterRegistryLink::class)
        ->toHaveKey('url', Url::class);
});

it('applies legacy type registration events to a fresh modern registry snapshot', function(
    string $registryClass,
    string $modernType,
    string $legacyServiceClass,
    string $legacyEvent,
    string $serviceClass,
    string $getter,
    string $retainedType,
    string $removedType,
) {
    $registry = app($registryClass);
    $registry->register($modernType, $retainedType);

    $calls = 0;
    $modernTypeWasVisible = [];

    YiiEvent::on($legacyServiceClass, $legacyEvent, function(RegisterComponentTypesEvent $event) use (
        &$calls,
        &$modernTypeWasVisible,
        $modernType,
        $retainedType,
    ) {
        $calls++;
        $modernTypeWasVisible[] = in_array($modernType, $event->types, true);
        $event->types = [$modernType, $retainedType];
    });

    $service = app($serviceClass);
    $firstRead = $registry->types();
    $secondRead = $service->{$getter}();
    $firstTypes = $firstRead instanceof Collection ? $firstRead->all() : $firstRead;
    $secondTypes = $secondRead instanceof Collection ? $secondRead->all() : $secondRead;

    expect($firstTypes)
        ->toContain($modernType, $retainedType)
        ->not()->toContain($removedType)
        ->and(array_search($modernType, $firstTypes, true))->toBeLessThan(array_search($retainedType, $firstTypes, true))
        ->and($secondTypes)
        ->toContain($modernType, $retainedType)
        ->not()->toContain($removedType)
        ->and(array_search($modernType, $secondTypes, true))->toBeLessThan(array_search($retainedType, $secondTypes, true))
        ->and($calls)->toBe(2)
        ->and($modernTypeWasVisible)->toBe([true, true]);

    YiiEvent::off($legacyServiceClass, $legacyEvent);

    $thirdRead = $registry->types();
    $thirdTypes = $thirdRead instanceof Collection ? $thirdRead->all() : $thirdRead;

    expect($thirdTypes)->toContain($modernType, $removedType);
})->with([
    'elements' => [
        ElementTypeRegistry::class,
        AdapterRegistryElement::class,
        LegacyElements::class,
        LegacyElements::EVENT_REGISTER_ELEMENT_TYPES,
        Elements::class,
        'getAllElementTypes',
        Entry::class,
        Address::class,
    ],
    'fields' => [
        FieldTypeRegistry::class,
        AdapterRegistryField::class,
        LegacyFields::class,
        LegacyFields::EVENT_REGISTER_FIELD_TYPES,
        Fields::class,
        'getAllFieldTypes',
        PlainText::class,
        Color::class,
    ],
    'widgets' => [
        WidgetTypeRegistry::class,
        AdapterRegistryWidget::class,
        LegacyDashboard::class,
        LegacyDashboard::EVENT_REGISTER_WIDGET_TYPES,
        Dashboard::class,
        'getAllWidgetTypes',
        Feed::class,
        CraftSupport::class,
    ],
    'utilities' => [
        UtilityTypeRegistry::class,
        AdapterRegistryUtility::class,
        LegacyUtilities::class,
        LegacyUtilities::EVENT_REGISTER_UTILITIES,
        Utilities::class,
        'getAllUtilityTypes',
        PhpInfo::class,
        SystemReport::class,
    ],
    'filesystems' => [
        FilesystemTypeRegistry::class,
        AdapterRegistryFilesystem::class,
        LegacyFilesystems::class,
        LegacyFilesystems::EVENT_REGISTER_FILESYSTEM_TYPES,
        Filesystems::class,
        'getAllFilesystemTypes',
        AdapterRetainedFilesystem::class,
        Local::class,
    ],
    'image transformers' => [
        ImageTransformerRegistry::class,
        AdapterRegistryImageTransformer::class,
        LegacyImageTransforms::class,
        LegacyImageTransforms::EVENT_REGISTER_IMAGE_TRANSFORMERS,
        ImageTransforms::class,
        'getAllImageTransformers',
        AdapterRetainedImageTransformer::class,
        ImageTransformer::class,
    ],
]);

it('preserves the legacy utility handled behavior', function() {
    $laterListenerWasCalled = false;

    YiiEvent::on(
        LegacyUtilities::class,
        LegacyUtilities::EVENT_REGISTER_UTILITIES,
        function(RegisterComponentTypesEvent $event) {
            $event->handled = true;
        },
    );

    LaravelEvent::listen(UtilitiesResolving::class, function() use (&$laterListenerWasCalled) {
        $laterListenerWasCalled = true;
    });

    app(UtilityTypeRegistry::class)->types();

    expect($laterListenerWasCalled)->toBeFalse();
});

abstract class AdapterRegistryElement extends Element
{
}

abstract class AdapterRegistryField extends Field
{
}

abstract class AdapterRegistryWidget extends Widget
{
}

class AdapterRegistryUtility extends Utility
{
    public static function displayName(): string
    {
        return 'Adapter registry utility';
    }

    public static function id(): string
    {
        return 'adapter-registry-utility';
    }

    public static function contentHtml(): string
    {
        return '';
    }
}

abstract class AdapterRegistryFilesystem extends Local
{
}

abstract class AdapterRetainedFilesystem extends Local
{
}

abstract class AdapterRegistryImageTransformer implements ImageTransformerInterface
{
}

abstract class AdapterRetainedImageTransformer implements ImageTransformerInterface
{
}

class AdapterRegistryLink extends Url
{
    public static function id(): string
    {
        return 'adapterRegistry';
    }
}

function resetAdapterLinkTypes(): void
{
    new ReflectionProperty(CoreLink::class, '_types')->setValue(null);
}
