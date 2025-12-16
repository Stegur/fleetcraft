<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

abstract class AbstractJsonAction
{
    /**
     * @param array<string, mixed>|list<array<string, mixed>> $data
     * @param int $statusCode
     *
     * @return ResponseInterface
     */
    protected function json(array $data, int $statusCode = 200): ResponseInterface
    {
        return new Response($statusCode, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
}
