<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Assignment;

use JsonException;
use RuntimeException;
use Psr\Http\Message\ResponseInterface;
use App\Fleet\Domain\Assignment\Assignment;
use Psr\Http\Message\ServerRequestInterface;
use App\Fleet\Domain\Assignment\AssignmentId;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Api\AssignmentResponse;

final class CancelAssignmentAction extends AbstractJsonAction
{
    public function __construct(
        private readonly AssignmentRepository $assignmentRepository,
    ) {}

    public function __invoke(ServerRequestInterface $request, string $assignmentId): ResponseInterface
    {
        try {
            /** @var Assignment $existing */
            $existing = $this->assignmentRepository->getById(
                new AssignmentId((int) $assignmentId),
            );
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Assignment not found.',
            ], 404);
        }

        $rawBody = (string) $request->getBody();
        $reason = null;

        if ($rawBody !== '') {
            try {
                /** @var array<string, mixed> $data */
                $data = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                return $this->json([
                    'error' => 'Invalid JSON payload',
                ], 400);
            }

            $reason = isset($data['reason']) ? (string) $data['reason'] : null;
        }

        try {
            $updated = $existing->cancel($reason);
        } catch (\Throwable $th) {
            return $this->json([
                'error' => 'Invalid assignment state.',
                'details' => $th->getMessage(),
            ], 422);
        }

        $updated = $this->assignmentRepository->save($updated);

        $responseDto = AssignmentResponse::fromAssignment($updated);

        return $this->json($responseDto->toArray(), 200);
    }
}
