<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Assignment;

use Psr\Http\Message\ResponseInterface;
use App\Fleet\Domain\Assignment\Assignment;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Api\AssignmentResponse;

final class ListAssignmentsAction extends AbstractJsonAction
{
    public function __construct(
        private readonly AssignmentRepository $assignmentRepository,
    ) {}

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
