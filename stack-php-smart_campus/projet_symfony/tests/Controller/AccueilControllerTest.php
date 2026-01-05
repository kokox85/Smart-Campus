<?php

namespace App\Tests\Controller;

use App\Entity\SystemeAcquisition;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class AccueilControllerTest extends WebTestCase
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
        // Supprimer les SA
        $sas = $this->entityManager->getRepository(SystemeAcquisition::class)->findAll();
        foreach ($sas as $sa) {
            $this->entityManager->remove($sa);
        }
        $this->entityManager->flush();
    }

    /**
     * Test simple : vérifie que la page technicien redirige si pas connecté
     */
    public function testPageTechnicienRedirectSiNonConnecte(): void
    {
        $this->client->request('GET', '/accueil-technicien');
        
        // Doit rediriger vers la page de login
        $this->assertResponseRedirects();
    }

    /**
     * Test simple : vérifie que la page technicien est accessible pour un technicien
     */
    public function testPageTechnicienAccessiblePourTechnicien(): void
    {
        // Créer et connecter un utilisateur technicien
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        $this->client->loginUser($user);
        
        $this->client->request('GET', '/accueil-technicien');
        
        // Doit retourner 200 OK
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test simple : vérifie que le titre de la page est correct
     */
    public function testPageTechnicienAfficheBonTitre(): void
    {
        // Créer et connecter un utilisateur technicien
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier que le titre contient "Technicien"
        $this->assertSelectorTextContains('h1', 'Technicien');
    }

    /**
     * Test simple : vérifie que les compteurs sont affichés
     */
    public function testPageTechnicienAfficheCompteurs(): void
    {
        // Créer un utilisateur technicien
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier que les labels des compteurs sont présents
        $this->assertSelectorTextContains('.recap-label', 'Installé');
        $this->assertSelectorTextContains('.recap-label', 'Stock');
        $this->assertSelectorTextContains('.recap-label', 'Intervention');
    }

    /**
     * Test simple : vérifie le comptage des SA installés
     */
    public function testCompteurSaInstalle(): void
    {
        // Créer quelques SA installés
        $sa1 = new SystemeAcquisition();
        $sa1->setIdSa('SA-001');
        $sa1->setEtat('installé-opérationnel');
        $sa1->setNumSerie('SN-001');
        
        $sa2 = new SystemeAcquisition();
        $sa2->setIdSa('SA-002');
        $sa2->setEtat('installé-hs');
        $sa2->setNumSerie('SN-002');
        
        $this->entityManager->persist($sa1);
        $this->entityManager->persist($sa2);
        $this->entityManager->flush();
        
        // Créer un utilisateur technicien
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier que le compteur affiche 2
        $this->assertSelectorTextContains('.recap-card.green .recap-number', '2');
    }

    /**
     * Test simple : vérifie le comptage des SA en stock
     */
    public function testCompteurSaStock(): void
    {
        // Créer quelques SA en stock
        $sa1 = new SystemeAcquisition();
        $sa1->setIdSa('SA-003');
        $sa1->setEtat('stock-disponible');
        $sa1->setNumSerie('SN-003');
        
        $this->entityManager->persist($sa1);
        $this->entityManager->flush();
        
        // Créer un utilisateur technicien
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier que le compteur affiche 1
        $this->assertSelectorTextContains('.recap-card.blue .recap-number', '1');
    }

    /**
     * Test simple : vérifie le comptage des SA nécessitant intervention
     */
    public function testCompteurSaIntervention(): void
    {
        // Créer quelques SA nécessitant intervention
        $sa1 = new SystemeAcquisition();
        $sa1->setIdSa('SA-004');
        $sa1->setEtat('à-installer');
        $sa1->setNumSerie('SN-004');
        
        $sa2 = new SystemeAcquisition();
        $sa2->setIdSa('SA-005');
        $sa2->setEtat('à-réparer');
        $sa2->setNumSerie('SN-005');
        
        $this->entityManager->persist($sa1);
        $this->entityManager->persist($sa2);
        $this->entityManager->flush();
        
        // Créer un utilisateur technicien
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier que le compteur affiche 2
        $this->assertSelectorTextContains('.recap-card.orange .recap-number', '2');
    }

    /**
     * Test simple : vérifie que les liens d'accès rapide sont présents
     */
    public function testLiensAccesRapide(): void
    {
        // Créer un utilisateur technicien
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier que les liens sont présents
        $this->assertSelectorExists('a[href*="gestion_sa"]');
        $this->assertSelectorExists('a[href*="consultation_demandes"]');
        $this->assertSelectorExists('a[href*="change_password"]');
    }
}
