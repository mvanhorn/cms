<?php

declare(strict_types=1);

use CraftCms\Cms\SystemMessage\Models\SystemMessage;
use CraftCms\Cms\SystemMessage\SystemMessageRegistry;
use Illuminate\Contracts\Foundation\Application;

it('resolves registered factories in key order and omits removed messages', function () {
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

    $first = $registry->resolve();
    $first->firstWhere('key', 'custom')->heading = 'Changed snapshot';
    $second = $registry->resolve();

    expect($second->pluck('key')->all())->toBe([
        'account_activation',
        'verify_new_email',
        'forgot_password',
        'custom',
        'after_custom',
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

    expect(fn () => $registry->resolve())->toThrow(InvalidArgumentException::class);
})->with([
    'invalid result' => ['invalid', fn () => new stdClass],
    'mismatched key' => ['expected', fn () => systemMessage('actual')],
]);

function systemMessage(string $key, string $heading = 'Heading'): SystemMessage
{
    return new SystemMessage([
        'key' => $key,
        'heading' => $heading,
        'subject' => 'Subject',
        'body' => 'Body',
    ]);
}
