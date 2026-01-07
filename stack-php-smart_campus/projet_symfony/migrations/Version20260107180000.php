<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour transformer les seuils par salle en seuils globaux
 */
final class Version20260107180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Supprime la relation avec Salle pour avoir des seuils globaux';
    }

    public function up(Schema $schema): void
    {
        // Supprimer la contrainte de clé étrangère
        $this->addSql('ALTER TABLE seuils_salle DROP FOREIGN KEY FK_C68B9A13DC304035');
        
        // Supprimer l'index unique
        $this->addSql('DROP INDEX UNIQ_C68B9A13DC304035 ON seuils_salle');
        
        // Supprimer la colonne salle_id
        $this->addSql('ALTER TABLE seuils_salle DROP salle_id');
        
        // Garder seulement le premier enregistrement (les autres seront supprimés)
        $this->addSql('DELETE FROM seuils_salle WHERE id NOT IN (SELECT min_id FROM (SELECT MIN(id) as min_id FROM seuils_salle) as t)');
    }

    public function down(Schema $schema): void
    {
        // Ajouter la colonne salle_id
        $this->addSql('ALTER TABLE seuils_salle ADD salle_id INT NOT NULL');
        
        // Ajouter l'index unique
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C68B9A13DC304035 ON seuils_salle (salle_id)');
        
        // Ajouter la contrainte de clé étrangère
        $this->addSql('ALTER TABLE seuils_salle ADD CONSTRAINT FK_C68B9A13DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
    }
}
