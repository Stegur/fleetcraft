<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http;

use App\Fleet\Domain\Assignment;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Presentation\Api\AssignmentResponse;
use App\Fleet\Domain\AssignmentRepositoryInterface;

final class ListAssignmentsAction extends AbstractJsonAction
{
    public function __construct(
        private readonly AssignmentRepositoryInterface $assignmentRepository,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        /** @var Assignment[] $assignments */
        $assignments = $this->assignmentRepository->all();

        $payload = [];
        foreach ($assignments as $assignment) {
            $payload[] = AssignmentResponse::fromAssignment($assignment)->toArray();
        }

        return $this->json($payload, 200);
    }
}
