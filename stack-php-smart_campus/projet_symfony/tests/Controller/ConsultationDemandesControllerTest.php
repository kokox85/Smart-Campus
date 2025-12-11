<?php

namespace App\Tests\Controller;

use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Entity\Demande;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class ConsultationDemandesControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Nettoyer la base de données avant chaque test
        $this->cleanDatabase();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
        $this->entityManager = null;
    }

    /**
     * Méthode helper pour nettoyer la base de données
     */
    private function cleanDatabase(): void
    {
        // Supprimer d'abord les demandes (dépendantes des salles et SA)
        $demandes = $this->entityManager->getRepository(Demande::class)->findAll();
        foreach ($demandes as $demande) {
            $this->entityManager->remove($demande);
        }
        $this->entityManager->flush();

        // Ensuite supprimer les salles (qui peuvent référencer des SA)
        $salles = $this->entityManager->getRepository(Salle::class)->findAll();
        foreach ($salles as $salle) {
            // Détacher le SA si présent
            if ($salle->getSaId() !== null) {
                $salle->setSaId(null);
            }
            $this->entityManager->remove($salle);
        }
        $this->entityManager->flush();

        // Enfin supprimer tous les SA
        $systemes = $this->entityManager->getRepository(SystemeAcquisition::class)->findAll();
        foreach ($systemes as $systeme) {
            $this->entityManager->remove($systeme);
        }
        $this->entityManager->flush();
        
        $this->entityManager->clear();
    }

    /**
     * Méthode helper pour créer une salle dans la base de données
     */
    private function createSalle(string $nomSalle = 'TestSalle', int $etage = 1, int $nbFenetres = 2): Salle
    {
        $salle = new Salle();
        $salle->setNomSalle($nomSalle);
        $salle->setEtage($etage);
        $salle->setNbFenetres($nbFenetres);
        $salle->setDateCreation(new \DateTime());

        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        return $salle;
    }

    /**
     * Méthode helper pour créer un SA dans la base de données
     */
    private function createSa(string $statut = 'Inactif'): SystemeAcquisition
    {
        $sa = new SystemeAcquisition();
        $sa->setStatut($statut);
        $sa->setDateCreation(new \DateTime());

        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        return $sa;
    }

    /**
     * Méthode helper pour créer une demande dans la base de données
     */
    private function createDemande(Salle $salle, SystemeAcquisition $sa, string $type, string $statut = 'En cours'): Demande
    {
        $demande = new Demande();
        $demande->setTypeDemande($type);
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut($statut);
        $demande->setIdSalle($salle);
        $demande->setIdSa($sa);

        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        return $demande;
    }
}
