<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260113101642 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE alerte (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, nom_capteur VARCHAR(50) NOT NULL, valeur DOUBLE PRECISION NOT NULL, criticite VARCHAR(50) NOT NULL, date_capture DATETIME NOT NULL, tendance VARCHAR(10) DEFAULT NULL, INDEX IDX_3AE753ADC304035 (salle_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE batiment (id INT AUTO_INCREMENT NOT NULL, nom_batiment VARCHAR(255) NOT NULL, nombre_etage INT NOT NULL, nombre_salle INT NOT NULL, adresse VARCHAR(255) NOT NULL, ville VARCHAR(255) NOT NULL, code_postal VARCHAR(10) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE demande (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, systeme_acquisition_id INT DEFAULT NULL, type_demande VARCHAR(255) NOT NULL, date_demande DATETIME NOT NULL, statut VARCHAR(255) NOT NULL, INDEX IDX_2694D7A5DC304035 (salle_id), INDEX IDX_2694D7A53572D180 (systeme_acquisition_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE donnees (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, systeme_acquisition_id INT NOT NULL, nom VARCHAR(255) NOT NULL, valeur VARCHAR(255) NOT NULL, date_capture DATETIME NOT NULL, description LONGTEXT DEFAULT NULL, INDEX IDX_7956F5B4DC304035 (salle_id), INDEX IDX_7956F5B43572D180 (systeme_acquisition_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE etage (id INT AUTO_INCREMENT NOT NULL, batiment_id INT NOT NULL, numero_etage INT NOT NULL, nombre_salle INT NOT NULL, INDEX IDX_2DDCF14BD6F6891B (batiment_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE salle (id INT AUTO_INCREMENT NOT NULL, etage_id INT NOT NULL, nom_salle VARCHAR(255) NOT NULL, nombre_fenetre INT NOT NULL, exposition VARCHAR(255) NOT NULL, dbname VARCHAR(255) DEFAULT NULL, INDEX IDX_4E977E5C984CE93F (etage_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE seuils_salle (id INT AUTO_INCREMENT NOT NULL, temperature_optimale_min DOUBLE PRECISION NOT NULL, temperature_optimale_max DOUBLE PRECISION NOT NULL, humidite_optimale_min DOUBLE PRECISION NOT NULL, humidite_optimale_max DOUBLE PRECISION NOT NULL, co2_optimal_min INT NOT NULL, co2_optimal_max INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE signalements (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, elements LONGTEXT NOT NULL COMMENT \'(DC2Type:simple_array)\', gravite VARCHAR(20) NOT NULL, description LONGTEXT DEFAULT NULL, datecreat DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_120AE27DC304035 (salle_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE systeme_acquisition (id INT AUTO_INCREMENT NOT NULL, salle_id INT DEFAULT NULL, date_creation DATETIME NOT NULL, etat VARCHAR(255) DEFAULT NULL, nom_sa VARCHAR(255) DEFAULT NULL, INDEX IDX_5F4381C9DC304035 (salle_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', password VARCHAR(255) NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', reset_token VARCHAR(100) DEFAULT NULL, reset_token_expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT FK_3AE753ADC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE demande ADD CONSTRAINT FK_2694D7A5DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE demande ADD CONSTRAINT FK_2694D7A53572D180 FOREIGN KEY (systeme_acquisition_id) REFERENCES systeme_acquisition (id)');
        $this->addSql('ALTER TABLE donnees ADD CONSTRAINT FK_7956F5B4DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE donnees ADD CONSTRAINT FK_7956F5B43572D180 FOREIGN KEY (systeme_acquisition_id) REFERENCES systeme_acquisition (id)');
        $this->addSql('ALTER TABLE etage ADD CONSTRAINT FK_2DDCF14BD6F6891B FOREIGN KEY (batiment_id) REFERENCES batiment (id)');
        $this->addSql('ALTER TABLE salle ADD CONSTRAINT FK_4E977E5C984CE93F FOREIGN KEY (etage_id) REFERENCES etage (id)');
        $this->addSql('ALTER TABLE signalements ADD CONSTRAINT FK_120AE27DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE systeme_acquisition ADD CONSTRAINT FK_5F4381C9DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE alerte DROP FOREIGN KEY FK_3AE753ADC304035');
        $this->addSql('ALTER TABLE demande DROP FOREIGN KEY FK_2694D7A5DC304035');
        $this->addSql('ALTER TABLE demande DROP FOREIGN KEY FK_2694D7A53572D180');
        $this->addSql('ALTER TABLE donnees DROP FOREIGN KEY FK_7956F5B4DC304035');
        $this->addSql('ALTER TABLE donnees DROP FOREIGN KEY FK_7956F5B43572D180');
        $this->addSql('ALTER TABLE etage DROP FOREIGN KEY FK_2DDCF14BD6F6891B');
        $this->addSql('ALTER TABLE salle DROP FOREIGN KEY FK_4E977E5C984CE93F');
        $this->addSql('ALTER TABLE signalements DROP FOREIGN KEY FK_120AE27DC304035');
        $this->addSql('ALTER TABLE systeme_acquisition DROP FOREIGN KEY FK_5F4381C9DC304035');
        $this->addSql('DROP TABLE alerte');
        $this->addSql('DROP TABLE batiment');
        $this->addSql('DROP TABLE demande');
        $this->addSql('DROP TABLE donnees');
        $this->addSql('DROP TABLE etage');
        $this->addSql('DROP TABLE salle');
        $this->addSql('DROP TABLE seuils_salle');
        $this->addSql('DROP TABLE signalements');
        $this->addSql('DROP TABLE systeme_acquisition');
        $this->addSql('DROP TABLE `user`');
    }
}
