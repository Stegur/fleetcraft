<?php

declare(strict_types=1);

namespace App\Fleet\Domain;

use InvalidArgumentException;

final class Vehicle
{
    private VehicleId $id;
    private Vin $vin;
    private RegistrationPlate $registrationPlate;
    private string $brand;
    private string $model;
    private string $fuelType;
    private int $year;
    private int $odometerKm;
    private \DateTimeImmutable $createdAt;

    private const MIN_YEAR = 1990;

    private function __construct(
        VehicleId $id,
        Vin $vin,
        RegistrationPlate $registrationPlate,
        string $brand,
        string $model,
        string $fuelType,
        int $year,
        int $odometerKm,
        \DateTimeImmutable $createdAt
    ) {
        $brand = trim($brand);
        if (!$brand) {
            throw new InvalidArgumentException('Brand must not be empty.');
        }

        $model = trim($model);
        if (!$model) {
            throw new InvalidArgumentException('Model must not be empty.');
        }

        $fuelType = trim($fuelType);
        if (!$fuelType) {
            throw new InvalidArgumentException('Fuel type must not be empty.');
        }

        $year = (int) $year;
        $currentYear = (int) (new \DateTimeImmutable('now'))->format('Y');
        if ($year < self::MIN_YEAR || $year > $currentYear) {
            throw new InvalidArgumentException('Year must be >= ' . self::MIN_YEAR . ' and <= ' . $currentYear . '.');
        }

        $odometerKm = (int) $odometerKm;
        if ($odometerKm < 0) {
            throw new InvalidArgumentException('Odometer km must be greater or equal to 0.');
        }

        $this->id = $id;
        $this->vin = $vin;
        $this->registrationPlate = $registrationPlate;
        $this->brand = $brand;
        $this->model = $model;
        $this->fuelType = $fuelType;
        $this->year = $year;
        $this->odometerKm = $odometerKm;
        $this->createdAt = $createdAt;

    }

    /**
     * Creating a new Vehicle
     *
     * @param Vin $vin
     * @param RegistrationPlate $registrationPlate
     * @param string $brand
     * @param string $model
     * @param string $fuelType
     * @param integer $year
     * 
     * @return Vehicle
     */
    public static function createNew(
        Vin $vin,
        RegistrationPlate $registrationPlate,
        string $brand,
        string $model,
        string $fuelType,
        int $year
    ): self {
        return new self(
            new VehicleId(0),
            $vin,
            $registrationPlate,
            $brand,
            $model,
            $fuelType,
            $year,
            0,
            new \DateTimeImmutable('now'),
        );
    }

    /**
     * Getting the Vehicle from the DB
     * 
     * @param VehicleId $id
     * @param Vin $vin
     * @param RegistrationPlate $registrationPlate
     * @param string $brand
     * @param string $model
     * @param string $fuelType
     * @param int $year
     * @param int $odometerKm
     * @param \DateTimeImmutable $createdAt
     * 
     * @return Vehicle
     */
    public static function restore(
        VehicleId $id,
        Vin $vin,
        RegistrationPlate $registrationPlate,
        string $brand,
        string $model,
        string $fuelType,
        int $year,
        int $odometerKm,
        \DateTimeImmutable $createdAt
    ): self {
        return new self(
            $id,
            $vin,
            $registrationPlate,
            $brand,
            $model,
            $fuelType,
            $year,
            $odometerKm,
            $createdAt,
        );
    }

    /**
     * @param VehicleId $vehicleId
     * 
     * @return Vehicle
     */
    public function withId(VehicleId $vehicleId): self
    {
        $clone = clone $this;
        $clone->id = $vehicleId;

        return $clone;
    }

    /**
     * Return a new Vehicle instance with updated odometer.
     *
     * @throws InvalidArgumentException
     */
    public function withOdometerKm(int $newOdometerKm): self
    {
        if ($newOdometerKm < 0) {
            throw new InvalidArgumentException('Odometer km must be greater or equal to 0.');
        }

        if ($newOdometerKm < $this->odometerKm) {
            throw new InvalidArgumentException(sprintf(
                'New odometer value (%d) cannot be less than current value (%d).',
                $newOdometerKm,
                $this->odometerKm,
            ));
        }

        if ($newOdometerKm === $this->odometerKm) {
            return $this;
        }

        $clone = clone $this;
        $clone->odometerKm = $newOdometerKm;

        return $clone;
    }

    // Getters

    public function id(): VehicleId
    {
        return $this->id;
    }

    public function vin(): Vin
    {
        return $this->vin;
    }

    public function registrationPlate(): RegistrationPlate
    {
        return $this->registrationPlate;
    }

    public function brand(): string
    {
        return $this->brand;
    }

    public function model(): string
    {
        return $this->model;
    }

    public function fuelType(): string
    {
        return $this->fuelType;
    }

    public function year(): int
    {
        return $this->year;
    }

    public function odometerKm(): int
    {
        return $this->odometerKm;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

}