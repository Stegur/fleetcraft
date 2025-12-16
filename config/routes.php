<?php

declare(strict_types=1);

use FastRoute\RouteCollector;
use App\Presentation\Http\HealthController;
use App\Identity\Presentation\Http\GetDriverAction;
use App\Identity\Presentation\Http\ListDriversAction;
use App\Identity\Presentation\Http\CreateDriverAction;
use App\Identity\Presentation\Http\DeleteDriverAction;
use App\Identity\Presentation\Http\UpdateDriverAction;
use App\Fleet\Presentation\Http\Vehicle\GetVehicleAction;
use App\Fleet\Presentation\Http\Vehicle\ListVehiclesAction;
use App\Fleet\Presentation\Http\Vehicle\CreateVehicleAction;
use App\Fleet\Presentation\Http\Vehicle\DeleteVehicleAction;
use App\Fleet\Presentation\Http\Vehicle\UpdateVehicleAction;
use App\Fleet\Presentation\Http\Vehicle\UpdateOdometerAction;
use App\Fleet\Presentation\Http\Assignment\GetAssignmentAction;
use App\Fleet\Presentation\Http\Assignment\ListAssignmentsAction;
use App\Fleet\Presentation\Http\Assignment\CancelAssignmentAction;
use App\Fleet\Presentation\Http\Assignment\CreateAssignmentAction;
use App\Fleet\Presentation\Http\Assignment\CompleteAssignmentAction;

/** @return callable(RouteCollector): void */
return function (RouteCollector $routeCollector): void {
    $routeCollector->addRoute(
        'GET',
        '/health',
        [HealthController::class, 'check']
    );

    // Routes for Vehicles
    $routeCollector->addRoute(
        'GET',
        '/vehicles/{vehicleId:\d+}',
        [GetVehicleAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'GET',
        '/vehicles',
        [ListVehiclesAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'POST',
        '/vehicles',
        [CreateVehicleAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'PUT',
        '/vehicles/{vehicleId:\d+}',
        [UpdateVehicleAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'DELETE',
        '/vehicles/{vehicleId:\d+}',
        [DeleteVehicleAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'PATCH',
        '/vehicles/{vehicleId:\d+}/odometer',
        [UpdateOdometerAction::class, '__invoke']
    );

    // Routes for Drivers
    $routeCollector->addRoute(
        'GET',
        '/drivers/{driverId:\d+}',
        [GetDriverAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'GET',
        '/drivers',
        [ListDriversAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'POST',
        '/drivers',
        [CreateDriverAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'PUT',
        '/drivers/{driverId:\d+}',
        [UpdateDriverAction::class, '__invoke']
    );
    $routeCollector->addRoute(
        'DELETE',
        '/drivers/{driverId:\d+}',
        [DeleteDriverAction::class, '__invoke']
    );

    // Routes for Assignments
    $routeCollector->addRoute(
        'POST',
        '/assignments',
        [CreateAssignmentAction::class, '__invoke'],
    );

    $routeCollector->addRoute(
        'GET',
        '/assignments/{assignmentId:\d+}',
        [GetAssignmentAction::class, '__invoke'],
    );

    $routeCollector->addRoute(
        'GET',
        '/assignments',
        [ListAssignmentsAction::class, '__invoke'],
    );

    $routeCollector->addRoute(
        'PATCH',
        '/assignments/{assignmentId:\d+}/complete',
        [CompleteAssignmentAction::class, '__invoke'],
    );

    $routeCollector->addRoute(
        'PATCH',
        '/assignments/{assignmentId:\d+}/cancel',
        [CancelAssignmentAction::class, '__invoke'],
    );

};