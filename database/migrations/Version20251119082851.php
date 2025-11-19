<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251119082851 extends AbstractMigration
{
    public function getDescription(): string
    {
        return  'Create drivers and vehicles tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE drivers (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            name TEXT NOT NULL,
            license_number TEXT NOT NULL UNIQUE,
            phone TEXT,
            created_at TEXT NOT NULL
        )');

        $this->addSql('CREATE TABLE vehicles (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            vin TEXT NOT NULL UNIQUE,
            reg_plate TEXT NOT NULL UNIQUE,
            brand TEXT NOT NULL,
            model TEXT NOT NULL,
            fuel_type TEXT NOT NULL,
            year INTEGER NOT NULL,
            odometer_km INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        )');

    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE vehicles');
        $this->addSql('DROP TABLE drivers');
    }
}
