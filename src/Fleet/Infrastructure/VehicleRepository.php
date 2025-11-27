<?php

declare(strict_types=1);

namespace App\Fleet\Infrastructure;

use RuntimeException;
use App\Fleet\Domain\Vin;
use App\Fleet\Domain\Vehicle;
use Doctrine\DBAL\Connection;
use App\Fleet\Domain\VehicleId;
use App\Fleet\Domain\RegistrationPlate;
use App\Fleet\Domain\VehicleRepositoryInterface;

final class VehicleRepository implements VehicleRepositoryInterface
{
    private const TABLE_NAME = 'vehicles';
    private Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Save or update the vehicle to the database
     * @param Vehicle $vehicle
     * 
     * @return Vehicle
     */
    public function save(Vehicle $vehicle): Vehicle
    {
        $row = $this->mapToRow($vehicle);

        $id = $vehicle->id()->value();

        // INSERT
        if ($id === 0) {
            unset($row['id']);
            $this->connection->insert(
                self::TABLE_NAME,
                $row,
            );

            $newId = (int) $this->connection->lastInsertId();

            return $vehicle->withId(new VehicleId($newId));
        }

        if (!$this->exists($vehicle->id())) {
            throw new RuntimeException(sprintf(
                'Cannot save vehicle with ID %d: record does not exist.',
                $id
            ));
        }

        // UPDATE
        $this->connection->update(
            self::TABLE_NAME,
            $row,
            ['id' => $id],
        );

        return $vehicle;
    }

    /**
     * @param Vehicle $vehicle
     * 
     * @return array<string, mixed>
     */
    private function mapToRow(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id()->value(),
            'vin' => $vehicle->vin()->value(),
            'reg_plate' => $vehicle->registrationPlate()->value(),
            'brand' => $vehicle->brand(),
            'model' => $vehicle->model(),
            'year' => $vehicle->year(),
            'fuel_type' => $vehicle->fuelType(),
            'odometer_km' => $vehicle->odometerKm(),
            'created_at' => $vehicle->createdAt()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param VehicleId $vehicleId
     *
     * @return bool
     */
    private function exists(VehicleId $vehicleId): bool
    {
        $sql = 'SELECT 1 FROM ' . self::TABLE_NAME . ' WHERE id = :id';
        $value = $this->connection->fetchOne($sql, [
            'id' => $vehicleId->value(),
        ]);

        return $value !== false;
    }

    /**
     * Getting a vehicle by ID 
     * @param VehicleId $vehicleId
     * 
     * @throws RuntimeException
     * 
     * @return Vehicle
     */
    public function getById(VehicleId $vehicleId): Vehicle
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM ' . self::TABLE_NAME . ' WHERE id = :id',
            ['id' => $vehicleId->value()],
        );

        if (!$row) {
            throw new RuntimeException('Vehicle was not found.');
        }

        $vehicle = $this->mapRowToVehicle($row);

        return $vehicle;
    }

    /**
     * @param array<string, mixed> $row
     * 
     * @return Vehicle
     */
    private function mapRowToVehicle(array $row): Vehicle
    {
        return Vehicle::restore(
            new VehicleId((int) $row['id']),
            new Vin($row['vin']),
            new RegistrationPlate($row['reg_plate']),
            $row['brand'],
            $row['model'],
            $row['fuel_type'],
            (int) $row['year'],
            (int) $row['odometer_km'],
            new \DateTimeImmutable($row['created_at']),
        );
    }

    /**
     * Get all vehicles
     * 
     * @return Vehicle[]
     */
    public function all(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::TABLE_NAME . ' ORDER BY id'
        );

        $vehicles = [];
        foreach ($rows as $row) {
            $vehicles[] = $this->mapRowToVehicle($row);
        }

        return $vehicles;
    }

    /**
     * Delete a vehicle by ID
     * @param VehicleId $vehicleId
     * 
     * @return void
     */
    public function delete(VehicleId $vehicleId): void
    {
        $this->connection->delete(
            self::TABLE_NAME,
            ['id' => $vehicleId->value()],
        );
    }
}