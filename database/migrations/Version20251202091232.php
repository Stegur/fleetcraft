<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251127000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create assignments table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE assignments (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            driver_id INTEGER NOT NULL,
            vehicle_id INTEGER NOT NULL,
            started_at TEXT NOT NULL,
            ended_at TEXT,
            status TEXT NOT NULL,
            note TEXT,
            FOREIGN KEY(driver_id) REFERENCES drivers(id),
            FOREIGN KEY(vehicle_id) REFERENCES vehicles(id)
        )');

        $this->addSql('CREATE INDEX idx_assignments_driver_id ON assignments (driver_id)');
        $this->addSql('CREATE INDEX idx_assignments_vehicle_id ON assignments (vehicle_id)');
        $this->addSql('CREATE INDEX idx_assignments_status ON assignments (status)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE assignments');
    }
}
