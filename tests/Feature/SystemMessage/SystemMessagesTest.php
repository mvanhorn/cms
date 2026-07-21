<?php

declare(strict_types=1);

use CraftCms\Cms\Edition;
use CraftCms\Cms\Support\Facades\Sites;
use CraftCms\Cms\SystemMessage\Events\SystemMessagesResolving;
use CraftCms\Cms\SystemMessage\Models\SystemMessage;
use CraftCms\Cms\SystemMessage\SystemMessageRegistry;
use CraftCms\Cms\SystemMessage\SystemMessages;
use Illuminate\Support\Facades\Event;

use function CraftCms\Cms\t;

beforeEach(function () {
    $this->systemMessages = app(SystemMessages::class);
});

it('resolves registered messages in the site locale before applying the cached compatibility event', function () {
    $localeBeforeTest = app()->getLocale();
    $unsupportedLocale = 'zz-ZZ';
    app()->setLocale($unsupportedLocale);

    $resolvedLocale = null;
    app(SystemMessageRegistry::class)->register('modern', function () use (&$resolvedLocale) {
        $resolvedLocale = app()->getLocale();

        return new SystemMessage([
            'key' => 'modern',
            'heading' => 'Modern message',
            'subject' => 'Modern message',
            'body' => 'Modern message',
        ]);
    });

    $eventCalls = 0;
    $registeredMessageWasVisible = false;

    Event::listen(SystemMessagesResolving::class, function (SystemMessagesResolving $event) use (&$eventCalls, &$registeredMessageWasVisible) {
        $eventCalls++;
        $registeredMessageWasVisible = $event->messages->contains('key', 'modern');
        $event->messages = collect([new SystemMessage([
            'key' => 'event',
            'heading' => 'Event message',
            'subject' => 'Event message',
            'body' => 'Event message',
        ])]);
    });

    $registryMessages = app(SystemMessageRegistry::class)->messages();
    $first = $this->systemMessages->getAllDefaultMessages();

    expect($registryMessages->keys()->all())->toBe(['event'])
        ->and($first->keys()->all())->toBe(['event'])
        ->and($this->systemMessages->getAllDefaultMessages())->toBe($first)
        ->and($eventCalls)->toBe(2)
        ->and($registeredMessageWasVisible)->toBeTrue()
        ->and($resolvedLocale)->toBe(Sites::getPrimarySite()->getLanguage())
        ->and(app()->getLocale())->toBe($unsupportedLocale);

    Event::forget(SystemMessagesResolving::class);
    app()->forgetInstance(SystemMessages::class);

    expect(app(SystemMessages::class)->getAllDefaultMessages())->toHaveKey('modern');

    app()->setLocale($localeBeforeTest);
});

it('can get messages including overrides', function () {
    $edition = Edition::get();

    Edition::set(Edition::Pro);

    expect($this->systemMessages->getAllMessages()->has('account_activation'))->toBeTrue();

    expect($this->systemMessages->getAllMessages()['account_activation']->subject)->toBe(t('account_activation_subject'));
    expect($this->systemMessages->getMessage('account_activation')->subject)->toBe(t('account_activation_subject'));

    $this->systemMessages->saveMessage(new SystemMessage([
        'key' => 'account_activation',
        'language' => 'en-US',
        'subject' => 'Overridden subject',
        'body' => '',
    ]));

    expect($this->systemMessages->getAllMessages()['account_activation']->subject)->toBe('Overridden subject');
    expect($this->systemMessages->getMessage('account_activation')->subject)->toBe('Overridden subject');

    Edition::set($edition);
});
