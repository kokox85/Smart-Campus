<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Corrected to remove special characters!
 */
final class Version20260105085644 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table signalements sans caractères spéciaux';
    }

    public function up(Schema $schema): void
    {
        // On crée la table avec "elements" au lieu de "élements"
        $this->addSql('CREATE TABLE signalements (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, elements LONGTEXT NOT NULL COMMENT \'(DC2Type:simple_array)\', gravite VARCHAR(20) NOT NULL, description LONGTEXT DEFAULT NULL, datecreat DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_120AE27DC304035 (salle_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE signalements ADD CONSTRAINT FK_120AE27DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
    }

    public function down(Schema $schema): void
    {
        // Suppression de la table et de la contrainte
        $this->addSql('ALTER TABLE signalements DROP FOREIGN KEY FK_120AE27DC304035');
        $this->addSql('DROP TABLE signalements');
    }
}