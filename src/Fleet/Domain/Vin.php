<?php

declare(strict_types=1);

namespace App\Fleet\Domain;

final class Vin
{
    private string $value;

    private const LENGTH = 17;

    public function __construct(string $value)
    {
        $value = mb_strtoupper(trim($value));

        if (strlen($value) !== self::LENGTH) {
            throw new \InvalidArgumentException('VIN must be exactly ' . self::LENGTH . ' characters long.');
        }

        if (!preg_match('/^[A-HJ-NPR-Z0-9]+$/', $value)) {
            throw new \InvalidArgumentException('VIN may only contain letters A–Z (except I, O, Q) and digits 0–9.');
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