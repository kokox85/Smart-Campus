<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260108082909 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE seuils_salle (id INT AUTO_INCREMENT NOT NULL, temperature_optimale_min DOUBLE PRECISION NOT NULL, temperature_optimale_max DOUBLE PRECISION NOT NULL, humidite_optimale_min DOUBLE PRECISION NOT NULL, humidite_optimale_max DOUBLE PRECISION NOT NULL, co2_optimal_min INT NOT NULL, co2_optimal_max INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE signalements (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, elements LONGTEXT NOT NULL COMMENT \'(DC2Type:simple_array)\', gravite VARCHAR(20) NOT NULL, description LONGTEXT DEFAULT NULL, datecreat DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_120AE27DC304035 (salle_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE signalements ADD CONSTRAINT FK_120AE27DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE signalements DROP FOREIGN KEY FK_120AE27DC304035');
        $this->addSql('DROP TABLE seuils_salle');
        $this->addSql('DROP TABLE signalements');
    }
}
