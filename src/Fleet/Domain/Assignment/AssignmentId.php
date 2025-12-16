<?php

declare(strict_types=1);

namespace App\Fleet\Domain\Assignment;

final class AssignmentId
{
    public function __construct(
        private readonly int $value,
    ) {}

    public function value(): int
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value();
    }
}
