<?php

declare(strict_types=1);

namespace App\Fleet\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use App\Identity\Domain\DriverId;

final class Assignment
{
    private AssignmentId $id;
    private DriverId $driverId;
    private VehicleId $vehicleId;
    private DateTimeImmutable $startedAt;
    private ?DateTimeImmutable $endedAt;
    private string $status;
    private ?string $note;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    private function __construct(
        AssignmentId $id,
        DriverId $driverId,
        VehicleId $vehicleId,
        DateTimeImmutable $startedAt,
        ?DateTimeImmutable $endedAt,
        string $status,
        ?string $note,
    ) {
        if (
            !in_array($status, [
                self::STATUS_ACTIVE,
                self::STATUS_COMPLETED,
                self::STATUS_CANCELLED,
            ], true)
        ) {
            throw new InvalidArgumentException('Invalid assignment status: ' . $status);
        }

        if ($endedAt !== null && $endedAt < $startedAt) {
            throw new InvalidArgumentException('EndedAt cannot be earlier than startedAt.');
        }

        if ($status === self::STATUS_ACTIVE && $endedAt !== null) {
            throw new InvalidArgumentException('Active assignment cannot have endedAt.');
        }

        $this->id = $id;
        $this->driverId = $driverId;
        $this->vehicleId = $vehicleId;
        $this->startedAt = $startedAt;
        $this->endedAt = $endedAt;
        $this->status = $status;
        $this->note = $note;
    }

    /**
     * Creating a new Assignment
     * 
     * @param DriverId $driverId
     * @param VehicleId $vehicleId
     * @param ?string $note
     * 
     * @return Assignment
     */
    public static function createNew(
        DriverId $driverId,
        VehicleId $vehicleId,
        ?string $note = null,
    ): self {
        return new self(
            new AssignmentId(0),
            $driverId,
            $vehicleId,
            new DateTimeImmutable('now'),
            null,
            self::STATUS_ACTIVE,
            $note,
        );
    }

    /**
     * Getting the Assignment from the DB
     * 
     * @param AssignmentId $id
     * @param DriverId $driverId
     * @param VehicleId $vehicleId
     * @param DateTimeImmutable $startedAt
     * @param ?string $endedAt
     * @param string $status
     * @param ?string $note
     * 
     * @return Assignment
     */
    public static function restore(
        AssignmentId $id,
        DriverId $driverId,
        VehicleId $vehicleId,
        DateTimeImmutable $startedAt,
        ?DateTimeImmutable $endedAt,
        string $status,
        ?string $note,
    ): self {
        return new self(
            $id,
            $driverId,
            $vehicleId,
            $startedAt,
            $endedAt,
            $status,
            $note,
        );
    }

    /**
     * @param AssignmentId $id
     * 
     * @return Assignment
     */
    public function withId(AssignmentId $id): self
    {
        $clone = clone $this;
        $clone->id = $id;

        return $clone;
    }

    /**
     * @param ?string $endedAt
     * 
     * @throws InvalidArgumentException
     * 
     * @return Assignment
     */
    public function complete(?DateTimeImmutable $endedAt = null): self
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            throw new InvalidArgumentException('Only active assignment can be completed.');
        }

        $endedAt = $endedAt ?? new DateTimeImmutable('now');

        if ($endedAt < $this->startedAt) {
            throw new InvalidArgumentException('EndedAt cannot be earlier than startedAt.');
        }

        $clone = clone $this;
        $clone->endedAt = $endedAt;
        $clone->status = self::STATUS_COMPLETED;

        return $clone;
    }

    /**
     * @param mixed $reason
     * @throws InvalidArgumentException
     * @return Assignment
     */
    public function cancel(?string $reason = null): self
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            throw new InvalidArgumentException('Only active assignment can be cancelled.');
        }

        $clone = clone $this;
        $clone->endedAt = new DateTimeImmutable('now');
        $clone->status = self::STATUS_CANCELLED;
        if ($reason !== null) {
            $clone->note = trim(($this->note ?? '') . ' ' . $reason);
        }

        return $clone;
    }

    // Getters

    public function id(): AssignmentId
    {
        return $this->id;
    }

    public function driverId(): DriverId
    {
        return $this->driverId;
    }

    public function vehicleId(): VehicleId
    {
        return $this->vehicleId;
    }

    public function startedAt(): DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function endedAt(): ?DateTimeImmutable
    {
        return $this->endedAt;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function note(): ?string
    {
        return $this->note;
    }
}
