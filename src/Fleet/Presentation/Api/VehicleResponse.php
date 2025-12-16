<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Api;

use App\Fleet\Domain\Vehicle\Vehicle;

final class VehicleResponse
{
    public function __construct(
        public readonly int $id,
        public readonly string $vin,
        public readonly string $regPlate,
        public readonly string $brand,
        public readonly string $model,
        public readonly string $fuelType,
        public readonly int $year,
        public readonly int $odometerKm,
        public readonly string $createdAt,
    ) {}

    /**
     * @param Vehicle $vehicle
     *
     * @return VehicleResponse
     */
    public static function fromVehicle(Vehicle $vehicle): self
    {
        return new self(
            $vehicle->id()->value(),
            $vehicle->vin()->value(),
            $vehicle->registrationPlate()->value(),
            $vehicle->brand(),
            $vehicle->model(),
            $vehicle->fuelType(),
            $vehicle->year(),
            $vehicle->odometerKm(),
            $vehicle->createdAt()->format('Y-m-d H:i:s'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'vin' => $this->vin,
            'reg_plate' => $this->regPlate,
            'brand' => $this->brand,
            'model' => $this->model,
            'fuel_type' => $this->fuelType,
            'year' => $this->year,
            'odometer_km' => $this->odometerKm,
            'created_at' => $this->createdAt,
        ];
    }
}
