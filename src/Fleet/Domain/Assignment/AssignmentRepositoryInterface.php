<?php

declare(strict_types=1);

namespace App\Fleet\Domain\Assignment;

use App\Identity\Domain\DriverId;
use App\Fleet\Domain\Vehicle\VehicleId;

interface AssignmentRepositoryInterface
{
    public function save(Assignment $assignment): Assignment;

    public function getById(AssignmentId $id): Assignment;

    /** @return Assignment[] */
    public function all(): array;

    public function delete(AssignmentId $id): void;

    public function hasActiveForDriver(DriverId $driverId): bool;

    public function hasActiveForVehicle(VehicleId $vehicleId): bool;
}
