<?php

declare(strict_types=1);
use App\Identity\Domain\DriverId;

it('creates DriverId', function () {
    $driverId = new DriverId(123);

    expect($driverId)->toBeInstanceOf(DriverId::class);
    expect($driverId->value())->toBe(123);
});
