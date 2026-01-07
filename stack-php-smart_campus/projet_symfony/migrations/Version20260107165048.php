<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107165048 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE signalements (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, elements LONGTEXT NOT NULL COMMENT \'(DC2Type:simple_array)\', gravite VARCHAR(20) NOT NULL, description LONGTEXT DEFAULT NULL, datecreat DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_120AE27DC304035 (salle_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', password VARCHAR(255) NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', reset_token VARCHAR(100) DEFAULT NULL, reset_token_expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE signalements ADD CONSTRAINT FK_120AE27DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT FK_3AE753ADC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT FK_3AE753AC310CCAD FOREIGN KEY (donnee_id) REFERENCES donnees (id)');
        $this->addSql('ALTER TABLE systeme_acquisition ADD etat VARCHAR(255) DEFAULT NULL, DROP statut, DROP statut_maintenance');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE signalements DROP FOREIGN KEY FK_120AE27DC304035');
        $this->addSql('DROP TABLE signalements');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('ALTER TABLE alerte DROP FOREIGN KEY FK_3AE753ADC304035');
        $this->addSql('ALTER TABLE alerte DROP FOREIGN KEY FK_3AE753AC310CCAD');
        $this->addSql('ALTER TABLE systeme_acquisition ADD statut VARCHAR(255) NOT NULL, ADD statut_maintenance VARCHAR(255) NOT NULL, DROP etat');
    }
}
