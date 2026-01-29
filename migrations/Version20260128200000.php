<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260128200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add image column to post table for JoliMediaBundle';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE post ADD image VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE post DROP image');
    }
}
