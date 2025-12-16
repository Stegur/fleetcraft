<?php

declare(strict_types=1);

namespace App\Fleet\Domain;

use InvalidArgumentException;

final class RegistrationPlate
{
    private const int MIN_LENGTH = 5;
    private const int MAX_LENGTH = 12;

    public function __construct(
        private string $value,
    ) {
        $this->value = mb_strtoupper(trim($value));

        $length = mb_strlen($this->value);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                'Registration plate length must be between ' . self::MIN_LENGTH . ' and ' . self::MAX_LENGTH . ' characters.',
            );
        }

        if (!preg_match('/^[A-Z0-9\- \p{Cyrillic}]+$/u', $this->value)) {
            throw new InvalidArgumentException(
                'Registration plate may only contain letters A–Z or А-Я, digits, spaces and dashes.',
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
