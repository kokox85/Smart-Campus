<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260112094036 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE seuils_salle (id INT AUTO_INCREMENT NOT NULL, temperature_optimale_min DOUBLE PRECISION NOT NULL, temperature_optimale_max DOUBLE PRECISION NOT NULL, humidite_optimale_min DOUBLE PRECISION NOT NULL, humidite_optimale_max DOUBLE PRECISION NOT NULL, co2_optimal_min INT NOT NULL, co2_optimal_max INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE salle ADD dbname VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE systeme_acquisition ADD nom_sa VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE seuils_salle');
        $this->addSql('ALTER TABLE systeme_acquisition DROP nom_sa');
        $this->addSql('ALTER TABLE salle DROP dbname');
    }
}
