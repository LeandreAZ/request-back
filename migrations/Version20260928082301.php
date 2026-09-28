<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260928082301 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE hunt ADD description VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE hunt ADD date_start TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE hunt ADD date_end TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE hunt ADD image VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE hunt DROP hunt_description');
        $this->addSql('ALTER TABLE hunt DROP hunt_date_start');
        $this->addSql('ALTER TABLE hunt DROP hunt_date_end');
        $this->addSql('ALTER TABLE hunt DROP hunt_image');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN hunt_label TO label');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN hunt_difficulty TO difficulty');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN hunt_duration TO duration');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN hunt_available TO available');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE hunt ADD hunt_description VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE hunt ADD hunt_date_start TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE hunt ADD hunt_date_end TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE hunt ADD hunt_image VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE hunt DROP description');
        $this->addSql('ALTER TABLE hunt DROP date_start');
        $this->addSql('ALTER TABLE hunt DROP date_end');
        $this->addSql('ALTER TABLE hunt DROP image');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN label TO hunt_label');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN difficulty TO hunt_difficulty');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN duration TO hunt_duration');
        $this->addSql('ALTER TABLE hunt RENAME COLUMN available TO hunt_available');
    }
}
