<?php

declare(strict_types=1);

namespace App\Fleet\Infrastructure;

use RuntimeException;
use Doctrine\DBAL\Connection;
use App\Fleet\Domain\VehicleId;
use App\Fleet\Domain\Assignment;
use App\Identity\Domain\DriverId;
use App\Fleet\Domain\AssignmentId;
use App\Fleet\Domain\AssignmentRepositoryInterface;

final class AssignmentRepository implements AssignmentRepositoryInterface
{
    private const TABLE_NAME = 'assignments';
    private Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Save or update the assignment to the database
     * @param Assignment $assignment
     * 
     * @throws RuntimeException
     * 
     * @return Assignment
     */
    public function save(Assignment $assignment): Assignment
    {
        $row = $this->mapToRow($assignment);

        $id = $assignment->id()->value();

        // INSERT
        if ($id === 0) {
            unset($row['id']);

            $this->connection->insert(self::TABLE_NAME, $row);

            $newId = (int) $this->connection->lastInsertId();

            return $assignment->withId(new AssignmentId($newId));
        }

        if (!$this->exists($assignment->id())) {
            throw new RuntimeException(sprintf(
                'Cannot save assignment with ID %d: record does not exist.',
                $id,
            ));
        }

        // UPDATE
        $this->connection->update(
            self::TABLE_NAME,
            $row,
            ['id' => $id],
        );

        return $assignment;
    }

    /**
     * @param Assignment $assignment
     * 
     * @return array<string, mixed>
     */
    private function mapToRow(Assignment $assignment): array
    {
        return [
            'id' => $assignment->id()->value(),
            'driver_id' => $assignment->driverId()->value(),
            'vehicle_id' => $assignment->vehicleId()->value(),
            'started_at' => $assignment->startedAt()->format('Y-m-d H:i:s'),
            'ended_at' => $assignment->endedAt()?->format('Y-m-d H:i:s'),
            'status' => $assignment->status(),
            'note' => $assignment->note(),
        ];
    }

    /**
     * @param AssignmentId $assignmentId
     * 
     * @return bool
     */
    private function exists(AssignmentId $assignmentId): bool
    {
        $sql = 'SELECT 1 FROM ' . self::TABLE_NAME . ' WHERE id = :id';
        $value = $this->connection->fetchOne($sql, [
            'id' => $assignmentId->value(),
        ]);

        return $value !== false;
    }

    /**
     * Getting a assignment by ID
     * @param AssignmentId $assignmentId
     * 
     * @throws RuntimeException
     * 
     * @return Assignment
     */
    public function getById(AssignmentId $assignmentId): Assignment
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM ' . self::TABLE_NAME . ' WHERE id = :id',
            ['id' => $assignmentId->value()],
        );

        if ($row === false) {
            throw new RuntimeException('Assignment was not found.');
        }

        return $this->mapRowToAssignment($row);
    }

    /**
     * @param array<string, mixed> $row
     * 
     * @return Assignment
     */
    private function mapRowToAssignment(array $row): Assignment
    {
        return Assignment::restore(
            new AssignmentId((int) $row['id']),
            new DriverId((int) $row['driver_id']),
            new VehicleId((int) $row['vehicle_id']),
            new \DateTimeImmutable($row['started_at']),
            $row['ended_at'] !== null ? new \DateTimeImmutable($row['ended_at']) : null,
            (string) $row['status'],
            $row['note'] !== null ? (string) $row['note'] : null,
        );
    }

    /**
     * Get all assignments
     * 
     * @return Assignment[]
     */
    public function all(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::TABLE_NAME . ' ORDER BY id',
        );

        $assignments = [];

        foreach ($rows as $row) {
            $assignments[] = $this->mapRowToAssignment($row);
        }

        return $assignments;
    }

    /**
     * Delete a assignment by ID
     * @param AssignmentId $assignmentId
     * 
     * @return void
     */
    public function delete(AssignmentId $assignmentId): void
    {
        $this->connection->delete(
            self::TABLE_NAME,
            ['id' => $assignmentId->value()],
        );
    }

    /**
     * @param DriverId $driverId
     * 
     * @return bool
     */
    public function hasActiveForDriver(DriverId $driverId): bool
    {
        $sql = 'SELECT 1 FROM ' . self::TABLE_NAME . ' 
                WHERE driver_id = :driver_id AND status = :status
                LIMIT 1';

        $result = $this->connection->fetchOne($sql, [
            'driver_id' => $driverId->value(),
            'status'    => Assignment::STATUS_ACTIVE,
        ]);

        return $result !== false;
    }

    /**
     * @param VehicleId $vehicleId
     * 
     * @return bool
     */
    public function hasActiveForVehicle(VehicleId $vehicleId): bool
    {
        $sql = 'SELECT 1 FROM ' . self::TABLE_NAME . ' 
                WHERE vehicle_id = :vehicle_id AND status = :status
                LIMIT 1';

        $result = $this->connection->fetchOne($sql, [
            'vehicle_id' => $vehicleId->value(),
            'status'     => Assignment::STATUS_ACTIVE,
        ]);

        return $result !== false;
    }

}
