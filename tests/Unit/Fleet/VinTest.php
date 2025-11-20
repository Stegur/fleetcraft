<?php

declare(strict_types=1);

use App\Fleet\Domain\Vin;

it('creates Vin from valid value', function () {
    $vin = new Vin('WDB12345678901234');

    expect($vin)->toBeInstanceOf(Vin::class);
    expect((string) $vin)->toBe('WDB12345678901234');
});

it('throws on invalid length', function () {
    new Vin('WDB123');
})->throws(\InvalidArgumentException::class);

it('throws on invalid characters', function () {
    new Vin('WDB1234567890O234');
})->throws(\InvalidArgumentException::class);

it('normalizes value', function () {
    $vin = new Vin('   wdb12345678901234  ');

    expect($vin->value())->toBe('WDB12345678901234');
});