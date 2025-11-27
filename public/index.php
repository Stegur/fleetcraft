<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;


require __DIR__ . '/../vendor/autoload.php';

$projectDir = dirname(__DIR__);

$envFile = $projectDir . '/env';
if (is_file($envFile)) {
    (new Symfony\Component\Dotenv\Dotenv())->usePutenv()->load($envFile);
}

/**
 * @var Psr\Container\ContainerInterface $container
 */
$container = require $projectDir . '/config/container.php';

// Build router
$dispatcher = FastRoute\simpleDispatcher(require $projectDir . '/config/routes.php');

// Build request
$psr17Factory = new Psr17Factory();
$creator = new ServerRequestCreator(
    $psr17Factory,
    $psr17Factory,
    $psr17Factory,
    $psr17Factory
);
$request = $creator->fromGlobals();

// Dispatch
$routeInfo = $dispatcher->dispatch($request->getMethod(), $request->getUri()->getPath());

$respond = function (ResponseInterface $response): void {
    http_response_code($response->getStatusCode());
    foreach ($response->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            header($name . ': ' . $value, false);
        }
    }
    echo (string) $response->getBody();
};

switch ($routeInfo[0]) {
    case FastRoute\Dispatcher::NOT_FOUND:
        $respond($psr17Factory->createResponse(404)->withBody($psr17Factory->createStream(json_encode(['error' => 'Not Found']))));
        break;
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        $respond($psr17Factory->createResponse(405)->withBody($psr17Factory->createStream(json_encode(['error' => 'Method Not Allowed']))));
        break;
    case FastRoute\Dispatcher::FOUND:
        [$class, $method] = $routeInfo[1];
        $vars = $routeInfo[2];
        $controller = $container->get($class);

        /**
         * @var ResponseInterface $response
         */
        $response = $controller->{$method}($request, ...array_values($vars));
        $respond($response);
        break;
}