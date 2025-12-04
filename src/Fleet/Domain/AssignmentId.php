<?php

declare(strict_types=1);

namespace App\Fleet\Domain;

final class AssignmentId
{
    private int $value;

    public function __construct(int $value)
    {
        $this->value = $value;
    }
    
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