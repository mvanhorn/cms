<?php

declare(strict_types=1);

use CraftCms\Cms\Support\Facades\I18N;
use CraftCms\Cms\SystemMessage\Events\SystemMessagesResolving;
use CraftCms\Cms\SystemMessage\Models\SystemMessage;
use CraftCms\Cms\SystemMessage\SystemMessageRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    I18N::shouldReceive('getSiteLocaleIds')->andReturn(collect([app()->getLocale()]));
    I18N::shouldReceive('translate')->andReturnUsing(fn (string $message) => $message);
});

it('resolves registered factories in message-key order and omits removed messages', function () {
    $calls = 0;
    $registry = app(SystemMessageRegistry::class);

    $registry->register('custom', fn () => systemMessage('custom', 'First'));
    $registry->register('after_custom', function (Application $application) use (&$calls) {
        $calls++;

        expect($application)->toBe(app());

        return systemMessage('after_custom', 'After');
    });
    $registry->register('custom', fn () => systemMessage('custom', 'Updated'));
    $registry->remove('test_email', 'missing');

    $first = $registry->messages();
    $first->firstWhere('key', 'custom')->heading = 'Changed snapshot';
    $second = $registry->messages();

    expect($second->pluck('key')->all())->toBe([
        'account_activation',
        'after_custom',
        'custom',
        'forgot_password',
        'verify_new_email',
    ])->and($second->firstWhere('key', 'custom')->heading)->toBe('Updated')
        ->and($calls)->toBe(2);
});

it('does not invoke factories during registration', function () {
    $resolved = false;
    $registry = app(SystemMessageRegistry::class);

    $registry->register('lazy', fn () => systemMessage('lazy'));
    $registry->register('lazy', function () use (&$resolved) {
        $resolved = true;

        return systemMessage('lazy');
    });

    expect($resolved)->toBeFalse();
});

it('rejects empty keys immediately', function () {
    $registry = app(SystemMessageRegistry::class);

    expect(fn () => $registry->register('', fn () => systemMessage('message')))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $registry->remove(''))
        ->toThrow(InvalidArgumentException::class);
});

it('rejects invalid factory results when resolving', function (string $key, Closure $resolve) {
    $registry = app(SystemMessageRegistry::class);
    $registry->register($key, $resolve);

    expect(fn () => $registry->messages())->toThrow(InvalidArgumentException::class);
})->with([
    'invalid result' => ['invalid', fn () => new stdClass],
    'mismatched key' => ['expected', fn () => systemMessage('actual')],
]);

it('allows resolving listeners to inspect messages without redispatching', function () {
    $registry = app(SystemMessageRegistry::class);
    $registry->register('custom', fn () => systemMessage('custom'));

    $calls = 0;
    $messagesSeenDuringResolution = collect();

    Event::listen(SystemMessagesResolving::class, function (SystemMessagesResolving $event) use ($registry, &$calls, &$messagesSeenDuringResolution) {
        $calls++;
        $messagesSeenDuringResolution = $registry->messages();
        $event->messages = collect([systemMessage('event')]);
    });

    expect($registry->messages())->toHaveKey('event')
        ->and($messagesSeenDuringResolution->contains('key', 'custom'))->toBeTrue()
        ->and($calls)->toBe(1);
});

function systemMessage(string $key, string $heading = 'Heading'): SystemMessage
{
    return new SystemMessage([
        'key' => $key,
        'heading' => $heading,
        'subject' => 'Subject',
        'body' => 'Body',
    ]);
}
