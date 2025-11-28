<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class Driver
{
    private DriverId $id;
    private string $name;
    private LicenseNumber $licenseNumber;
    private ?string $phone;
    private \DateTimeImmutable $createdAt;

    private function __construct(
        DriverId $id,
        string $name,
        LicenseNumber $licenseNumber,
        ?string $phone,
        \DateTimeImmutable $createdAt,
    ) {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Name must not be empty.');
        }

        if ($phone !== null) {
            $phone = trim($phone);

            if ($phone === '') {
                $phone = null;
            }
        }

        $this->id = $id;
        $this->name = $name;
        $this->phone = $phone;
        $this->licenseNumber = $licenseNumber;
        $this->createdAt = $createdAt;
    }

    /**
     * Creating a new Driver
     * 
     * @param string $name
     * @param LicenseNumber $licenseNumber
     * @param ?string $phone
     * 
     * @return Driver
     */
    public static function createNew(
        string $name,
        LicenseNumber $licenseNumber,
        ?string $phone
    ): self {
        return new self(
            new DriverId(0),
            $name,
            $licenseNumber,
            $phone,
            new \DateTimeImmutable('now'),
        );
    }

    /**
     * Getting the Driver from the DB
     * 
     * @param DriverId $id
     * @param string $name
     * @param LicenseNumber $licenseNumber
     * @param ?string $phone
     * @param \DateTimeImmutable $createdAt
     * 
     * @return Driver
     */
    public static function restore(
        DriverId $id,
        string $name,
        LicenseNumber $licenseNumber,
        ?string $phone,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self(
            $id,
            $name,
            $licenseNumber,
            $phone,
            $createdAt,
        );
    }

    /**
     * @param DriverId $driverId
     * 
     * @return Driver
     */
    public function withId(DriverId $driverId): self
    {
        $clone = clone $this;
        $clone->id = $driverId;

        return $clone;
    }

    // Getters

    public function id(): DriverId
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function licenseNumber(): LicenseNumber
    {
        return $this->licenseNumber;
    }

    public function phone(): ?string
    {
        return $this->phone;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}