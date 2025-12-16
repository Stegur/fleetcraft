<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Assignment;

use RuntimeException;
use Psr\Http\Message\ResponseInterface;
use App\Fleet\Domain\Assignment\Assignment;
use Psr\Http\Message\ServerRequestInterface;
use App\Fleet\Domain\Assignment\AssignmentId;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Api\AssignmentResponse;

final class GetAssignmentAction extends AbstractJsonAction
{
    public function __construct(
        private readonly AssignmentRepository $assignmentRepository,
    ) {}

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
