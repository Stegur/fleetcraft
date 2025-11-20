<?php

declare(strict_types=1);

use App\Identity\Domain\LicenseNumber;

it('creates LicenseNumber from valid value', function () {
    $licenseNumber = new LicenseNumber('AB-123');

    expect($licenseNumber)->toBeInstanceOf(LicenseNumber::class);
    expect((string) $licenseNumber)->toBe('AB-123');
});

it('throws on invalid length - too short', function () {
    new LicenseNumber('123');
})->throws(\InvalidArgumentException::class);

it('throws on invalid length - too long', function () {
    new LicenseNumber('asdasd123sadwedfasxzxasdasd123sadwedfasxzx');
})->throws(\InvalidArgumentException::class);

it('throws on invalid characters', function () {
    new LicenseNumber('A$123');
})->throws(\InvalidArgumentException::class);

it('normalizes value', function () {
    $licenseNumber = new LicenseNumber('   ab-123  ');

    expect($licenseNumber->value())->toBe('AB-123');
});