<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Api;

use App\Fleet\Domain\Assignment\Assignment;

final class AssignmentResponse
{
    public function __construct(
        public readonly int $id,
        public readonly int $driverId,
        public readonly int $vehicleId,
        public readonly string $status,
        public readonly string $startedAt,
        public readonly ?string $endedAt,
        public readonly ?string $note,
    ) {}

    public static function fromAssignment(Assignment $assignment): self
    {
        return new self(
            $assignment->id()->value(),
            $assignment->driverId()->value(),
            $assignment->vehicleId()->value(),
            $assignment->status(),
            $assignment->startedAt()->format('Y-m-d H:i:s'),
            $assignment->endedAt()?->format('Y-m-d H:i:s'),
            $assignment->note(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'driver_id' => $this->driverId,
            'vehicle_id' => $this->vehicleId,
            'status' => $this->status,
            'started_at' => $this->startedAt,
            'ended_at' => $this->endedAt,
            'note' => $this->note,
        ];
    }
}
