<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219145756 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make config.carousel LONGTEXT to match the entity mapping';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE config CHANGE carousel carousel LONGTEXT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE config CHANGE carousel carousel TEXT NOT NULL');
    }
}
