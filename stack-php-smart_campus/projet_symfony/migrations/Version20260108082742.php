<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260108082742 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE salle ADD dbname VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE systeme_acquisition ADD etat VARCHAR(255) DEFAULT NULL, DROP statut, DROP statut_maintenance');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE salle DROP dbname');
        $this->addSql('ALTER TABLE systeme_acquisition ADD statut VARCHAR(255) NOT NULL, ADD statut_maintenance VARCHAR(255) NOT NULL, DROP etat');
    }
}
