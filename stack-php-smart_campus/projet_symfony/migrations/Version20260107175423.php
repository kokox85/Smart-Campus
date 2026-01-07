<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107175423 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE seuils_salle (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, temperature_optimale_min DOUBLE PRECISION NOT NULL, temperature_optimale_max DOUBLE PRECISION NOT NULL, humidite_optimale_min DOUBLE PRECISION NOT NULL, humidite_optimale_max DOUBLE PRECISION NOT NULL, co2_optimal_min INT NOT NULL, co2_optimal_max INT NOT NULL, UNIQUE INDEX UNIQ_C68B9A13DC304035 (salle_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE seuils_salle ADD CONSTRAINT FK_C68B9A13DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE seuils_salle DROP FOREIGN KEY FK_C68B9A13DC304035');
        $this->addSql('DROP TABLE seuils_salle');
    }
}
