<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class LicenseNumber
{
    private string $value;
    private const MIN_LENGTH = 4;
    private const MAX_LENGTH = 32;

    public function __construct(string $value)
    {
        $value = mb_strtoupper(trim($value));

        $length = strlen($value);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(
                'License number length must be between ' . self::MIN_LENGTH . ' and ' . self::MAX_LENGTH . ' characters.'
            );

        }

        if (!preg_match('/^[A-Z0-9\- ]+$/u', $value)) {
            throw new \InvalidArgumentException(
                'License number may contain only letters A-Z, digits, spaces and dashes.'
            );
        }

        $this->value = $value;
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