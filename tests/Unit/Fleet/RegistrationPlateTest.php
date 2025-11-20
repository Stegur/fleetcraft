<?php

declare(strict_types=1);

use App\Fleet\Domain\RegistrationPlate;

it('creates RegistrationPlate from valid latin value', function () {
    $plate = new RegistrationPlate('AB 123-CD');

    expect($plate)->toBeInstanceOf(RegistrationPlate::class);
    expect((string) $plate)->toBe('AB 123-CD');
});

it('creates RegistrationPlate from valid cyrillic value', function () {
    $plate = new RegistrationPlate('ЯК 123-ПЙ');

    expect($plate)->toBeInstanceOf(RegistrationPlate::class);
    expect((string) $plate)->toBe('ЯК 123-ПЙ');
});

it('throws on invalid length - too short', function () {
    new RegistrationPlate('AB12');
})->throws(\InvalidArgumentException::class);

it('throws on invalid length - too long', function () {
    new RegistrationPlate('AA 1234 BB 99');
})->throws(\InvalidArgumentException::class);

it('throws on invalid characters', function () {
    new RegistrationPlate('A$123');
})->throws(\InvalidArgumentException::class);

it('normalizes value', function () {
    $plate = new RegistrationPlate('   ab-123  ');

    expect($plate->value())->toBe('AB-123');
});