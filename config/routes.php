<?php

declare(strict_types=1);

use FastRoute\RouteCollector;

/** @return callable(RouteCollector): void */
return function (RouteCollector $routeCollector): void {
    $routeCollector->addRoute('GET', '/health', ['App\\Presentation\\Http\\HealthController', 'check']);
};