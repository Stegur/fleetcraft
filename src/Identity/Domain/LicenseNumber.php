<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use InvalidArgumentException;

final class LicenseNumber
{
    private const int MIN_LENGTH = 4;
    private const int MAX_LENGTH = 32;

    public function __construct(
        private string $value,
    ) {
        $this->value = mb_strtoupper(trim($value));

        $length = strlen($this->value);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                'License number length must be between ' . self::MIN_LENGTH . ' and ' . self::MAX_LENGTH . ' characters.',
            );

        }

        if (!preg_match('/^[A-Z0-9\- ]+$/u', $this->value)) {
            throw new InvalidArgumentException(
                'License number may contain only letters A-Z, digits, spaces and dashes.',
            );
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value();
    }
}
