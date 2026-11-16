<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261023141229 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store hunt durations in seconds instead of minutes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('UPDATE hunt SET duration = duration * 60');
    }

    public function down(Schema $schema): void
    {
        // arrondi à la minute supérieure pour ne jamais obtenir une durée nulle
        $this->addSql('UPDATE hunt SET duration = CEIL(duration / 60.0)');
    }
}
