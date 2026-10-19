<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261019070947 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE hunt ALTER duration SET NOT NULL');
        $this->addSql('ALTER TABLE participate RENAME COLUMN resumed_at TO last_time_checkpoint');
        $this->addSql('ALTER TABLE play ADD riddle_malus INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE hunt ALTER duration DROP NOT NULL');
        $this->addSql('ALTER TABLE participate RENAME COLUMN last_time_checkpoint TO resumed_at');
        $this->addSql('ALTER TABLE play DROP riddle_malus');
    }
}
