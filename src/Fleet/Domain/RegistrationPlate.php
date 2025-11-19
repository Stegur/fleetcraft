<?php

declare(strict_types=1);

namespace App\Fleet\Domain;

final class RegistrationPlate
{
    private string $value;
    private const MIN_LENGTH = 5;
    private const MAX_LENGTH = 12;

    public function __construct(string $value)
    {
        $value = mb_strtoupper(trim($value));

        $length = mb_strlen($value);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(
                'Registration plate length must be between ' . self::MIN_LENGTH . ' and ' . self::MAX_LENGTH . ' characters.'
            );
        }

        if (!preg_match('/^[A-Z0-9\- \p{Cyrillic}]+$/u', $value)) {
            throw new \InvalidArgumentException(
                'Registration plate may only contain letters A–Z or А-Я, digits, spaces and dashes.'
            );
        }

        $this->value = $value; 
    }

    public function value(): string
    {
        return $this->value;
    }

    public function __toString():string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value();
    }
}

