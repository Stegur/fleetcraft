<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure;

use App\Identity\Domain\Driver;
use App\Identity\Domain\DriverId;
use App\Identity\Domain\DriverRepositoryInterface;
use App\Identity\Domain\LicenseNumber;
use Doctrine\DBAL\Connection;
use RuntimeException;

final class DriverRepository implements DriverRepositoryInterface
{
    private const TABLE_NAME = 'drivers';
    private Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    public function save(Driver $driver): void
    {
        $row = $this->mapToRow($driver);

        $exists = $this->exists($driver->id());

        if ($exists) {
            // UPDATE
            $this->connection->update(
                self::TABLE_NAME,
                $row,
                ['id' => $row['id']],
            );
        } else {
            // INSERT
            $this->connection->insert(
                self::TABLE_NAME,
                $row,
            );
        }
    }

    /**
     * @param Driver $driver
     * 
     * @return array<string, mixed>
     */
    private function mapToRow(Driver $driver): array
    {
        return [
            'id' => $driver->id()->value(),
            'name' => $driver->name(),
            'license_number' => $driver->licenseNumber()->value(),
            'phone' => $driver->phone(),
            'created_at' => $driver->createdAt()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param DriverId $driverId
     * 
     * @return bool
     */
    private function exists(DriverId $driverId): bool
    {
        $sql = 'SELECT 1 FROM ' . self::TABLE_NAME . ' WHERE id = :id';
        $value = $this->connection->fetchOne($sql, [
            'id' => $driverId->value(),
        ]);

        return $value !== false;
    }

    /**
     * @param DriverId $driverId
     *
     * @throws RuntimeException
     * 
     * @return Driver
     */
    public function getById(DriverId $driverId): Driver
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM ' . self::TABLE_NAME . ' WHERE id = :id',
            ['id' => $driverId->value()],
        );

        if (!$row) {
            throw new RuntimeException('Driver was not found.');
        }

        $driver = $this->mapRowToDriver($row);

        return $driver;
    }

    /**
     * @param array<string, mixed> $row
     * 
     * @return Driver
     */
    private function mapRowToDriver(array $row): Driver
    {
        return Driver::restore(
            new DriverId((int) $row['id']),
            $row['name'],
            new LicenseNumber($row['license_number']),
            $row['phone'],
            new \DateTimeImmutable($row['created_at']),
        );
    }

    /**
     * @return Driver[]
     */
    public function all(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::TABLE_NAME . ' ORDER BY id',
        );

        $drivers = [];
        foreach ($rows as $row) {
            $drivers[] = $this->mapRowToDriver($row);
        }

        return $drivers;
    }
}