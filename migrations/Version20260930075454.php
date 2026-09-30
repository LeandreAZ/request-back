<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260930075454 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BELONG ON belong (participant_id, team_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PARTICIPATE ON participate (participant_id, hunt_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PLAY ON play (participant_id, riddle_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_BELONG');
        $this->addSql('DROP INDEX UNIQ_PARTICIPATE');
        $this->addSql('DROP INDEX UNIQ_PLAY');
    }
}
