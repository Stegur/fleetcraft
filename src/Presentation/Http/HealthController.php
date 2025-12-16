<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use DateTimeImmutable;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HealthController
{
    public function check(ServerRequestInterface $request): ResponseInterface
    {
        $payload = [
            'status' => 'ok',
            'time' => new DateTimeImmutable()->format(DATE_ATOM),
        ];

        return new Response(200, [
            'Content-Type' => 'application/json',
        ], json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
