<?php

declare(strict_types=1);

use App\Fleet\Domain\Vin;
use App\Fleet\Domain\Vehicle\Vehicle;
use App\Fleet\Domain\RegistrationPlate;

it('updates odometer when new value is greater', function () {
    $vehicle = Vehicle::createNew(
        vin: new Vin('1HGCM82633A123456'),
        registrationPlate: new RegistrationPlate('AB 123-CD'),
        brand: 'Toyota',
        model: 'Corolla',
        fuelType: 'Gasoline',
        year: 2020,
    );

    $updated = $vehicle->withOdometerKm(5000);

    expect($updated->odometerKm())->toBe(5000);
    expect($updated)->not()->toBe($vehicle);
});

it('throws when new odometer is less than current', function () {
    $vehicle = Vehicle::createNew(
        vin: new Vin('1HGCM82633A123456'),
        registrationPlate: new RegistrationPlate('AB 123-CD'),
        brand: 'Toyota',
        model: 'Corolla',
        fuelType: 'Gasoline',
        year: 2020,
    );

    $vehicle = $vehicle->withOdometerKm(1000);

    $vehicle->withOdometerKm(500);
})->throws(InvalidArgumentException::class);

it('throws when odometer is negative', function () {
    $vehicle = Vehicle::createNew(
        vin: new Vin('1HGCM82633A123456'),
        registrationPlate: new RegistrationPlate('AB 123-CD'),
        brand: 'Toyota',
        model: 'Corolla',
        fuelType: 'Gasoline',
        year: 2020,
    );

    $vehicle->withOdometerKm(-100);
})->throws(InvalidArgumentException::class);
