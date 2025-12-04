<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http;

use RuntimeException;
use App\Fleet\Domain\Assignment;
use App\Fleet\Domain\AssignmentId;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Presentation\Api\AssignmentResponse;
use App\Fleet\Domain\AssignmentRepositoryInterface;

final class GetAssignmentAction extends AbstractJsonAction
{
    public function __construct(
        private readonly AssignmentRepositoryInterface $assignmentRepository,
    ) {
    }

    public function __invoke(ServerRequestInterface $request, string $assignmentId): ResponseInterface
    {
        try {
            /** @var Assignment $assignment */
            $assignment = $this->assignmentRepository->getById(
                new AssignmentId((int) $assignmentId),
            );
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Assignment not found.',
            ], 404);
        }

        $responseDto = AssignmentResponse::fromAssignment($assignment);

        return $this->json($responseDto->toArray(), 200);
    }
}
