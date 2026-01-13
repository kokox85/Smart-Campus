<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260112203037 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE alerte DROP FOREIGN KEY FK_3AE753AC310CCAD');
        $this->addSql('DROP INDEX UNIQ_3AE753AC310CCAD ON alerte');
        $this->addSql('ALTER TABLE alerte ADD nom_capteur VARCHAR(50) NOT NULL, ADD valeur DOUBLE PRECISION NOT NULL, ADD date_capture DATETIME NOT NULL, DROP donnee_id');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE alerte ADD donnee_id INT NOT NULL, DROP nom_capteur, DROP valeur, DROP date_capture');
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT FK_3AE753AC310CCAD FOREIGN KEY (donnee_id) REFERENCES donnees (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3AE753AC310CCAD ON alerte (donnee_id)');
    }
}
