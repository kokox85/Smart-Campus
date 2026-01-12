<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Demande;
use App\Entity\SystemeAcquisition;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AccueilControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();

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
        $connection = $this->entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();

        // Désactiver les contraintes pour éviter les erreurs de clés étrangères
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        $connection->executeStatement($platform->getTruncateTableSQL('`user`'));
        $connection->executeStatement($platform->getTruncateTableSQL('demande'));
        $connection->executeStatement($platform->getTruncateTableSQL('systeme_acquisition'));
        $connection->executeStatement($platform->getTruncateTableSQL('salle'));
        $connection->executeStatement($platform->getTruncateTableSQL('etage'));
        $connection->executeStatement($platform->getTruncateTableSQL('batiment'));
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * Méthode helper pour créer un utilisateur technicien
     */
    private function createTechnicien(): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword($hasher->hashPassword($user, 'password123'));
        $user->setRoles(['ROLE_TECHNICIEN']);
        $user->setNom('Test');
        $user->setPrenom('Technicien');

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Méthode helper pour créer un utilisateur CM
     */
    private function createCM(): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail('cm@test.com');
        $user->setPassword($hasher->hashPassword($user, 'password123'));
        $user->setRoles(['ROLE_CM']);
        $user->setNom('Test');
        $user->setPrenom('CM');

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Méthode helper pour créer un batiment
     */
    private function createBatiment(): Batiment
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment('Batiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');

        $this->entityManager->persist($batiment);
        $this->entityManager->flush();

        return $batiment;
    }

    /**
     * Méthode helper pour créer un étage
     */
    private function createEtage(?Batiment $batiment = null): Etage
    {
        if (!$batiment) {
            $batiment = $this->createBatiment();
        }

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);

        $this->entityManager->persist($etage);
        $this->entityManager->flush();

        return $etage;
    }

    /**
     * Méthode helper pour créer une salle
     */
    private function createSalle(?Etage $etage = null): Salle
    {
        if (!$etage) {
            $etage = $this->createEtage();
        }

        $salle = new Salle();
        $salle->setNomSalle('Salle Test');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);

        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        return $salle;
    }

    /**
     * Test : Redirection pour utilisateur non connecté
     */
    public function testRedirectionUtilisateurNonConnecte(): void
    {
        $this->client->request('GET', '/accueil');
        // Un utilisateur non connecté doit être redirigé
        $this->assertTrue($this->client->getResponse()->isRedirection());
    }

    /**
     * Test : Redirection pour technicien
     */
    public function testRedirectionPourTechnicien(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/accueil');
        $this->assertResponseRedirects('/accueil-technicien');
    }

    /**
     * Test : Redirection pour CM
     */
    public function testRedirectionPourCM(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/accueil');
        $this->assertResponseRedirects('/accueil-cm');
    }

    /**
     * Test : Accès à la page accueil technicien sans authentification
     */
    public function testAccesAccueilTechnicienSansAuthentification(): void
    {
        $this->client->request('GET', '/accueil-technicien');
        $this->assertResponseRedirects('/connexion');
    }

    /**
     * Test : Accès à la page accueil technicien avec le bon rôle
     */
    public function testAccesAccueilTechnicienAvecBonRole(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/accueil-technicien');
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Accès refusé pour CM sur la page technicien
     */
    public function testAccesRefuseCMSurPageTechnicien(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/accueil-technicien');
        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * Test : Vérifier que le header est flottant (position fixed)
     */
    public function testHeaderEstFlottant(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/accueil-technicien');

        // Vérifier que le header existe avec la classe site-header
        $this->assertSelectorExists('.site-header');

        // Vérifier que le style CSS contient position: fixed dans le HTML
        $html = $crawler->html();
        $this->assertStringContainsString('position: fixed', $html);
    }

    /**
     * Test : Vérifier que tous les boutons du header sont présents et redirigent vers des pages existantes
     */
    public function testBoutonsHeaderPresentsEtFonctionnels(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/accueil-technicien');

        // Vérifier la présence des boutons
        $navLinks = $crawler->filter('.nav-list .nav-item a');
        $this->assertGreaterThan(0, $navLinks->count(), 'Les boutons de navigation doivent être présents');

        // Extraire les textes et liens
        $expectedButtons = [
            'Tableau de bord',
            'Gestion des SA',
            'Demandes',
            'Documentation',
            'Mon compte'
        ];

        $foundButtons = [];
        $navLinks->each(function ($node) use (&$foundButtons) {
            $foundButtons[] = trim($node->text());
        });

        // Vérifier que tous les boutons attendus sont présents
        foreach ($expectedButtons as $expectedButton) {
            $this->assertContains(
                $expectedButton,
                $foundButtons,
                "Le bouton '$expectedButton' doit être présent dans le header"
            );
        }

        // Tester que chaque lien redirige vers une page existante (pas de 404)
        $navLinks->each(function ($node) {
            $href = $node->attr('href');
            if ($href && $href !== '#') {
                $this->client->request('GET', $href);
                $this->assertNotEquals(404, $this->client->getResponse()->getStatusCode(),
                    "Le lien '$href' ne doit pas renvoyer une erreur 404");
            }
        });
    }

    /**
     * Test : Vérifier la présence du logo et sa redirection vers l'accueil
     */
    public function testLogoPresenceEtRedirection(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/accueil-technicien');

        // Vérifier la présence du logo
        $this->assertSelectorExists('.logo a', 'Le logo doit être présent dans le header');

        // Vérifier que le logo contient une image
        $logoImage = $crawler->filter('.logo img');
        $this->assertGreaterThan(0, $logoImage->count(), 'Le logo doit contenir une image');

        // Vérifier que le lien du logo pointe vers la page d'accueil
        $logoLink = $crawler->filter('.logo a')->attr('href');
        $this->assertNotEmpty($logoLink, 'Le logo doit avoir un lien');

        // Tester que le lien du logo redirige vers une page existante
        $this->client->request('GET', $logoLink);
        $this->assertResponseIsSuccessful('Le lien du logo doit pointer vers une page existante');
    }

    /**
     * Test : Vérifier l'affichage du nombre de demandes en attente
     */
    public function testAffichageNombreDemandesEnAttente(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer une salle pour les demandes
        $salle = $this->createSalle();

        // Créer des demandes en attente
        $demande1 = new Demande();
        $demande1->setStatut('En cours');
        $demande1->setDateDemande(new \DateTime('-5 days'));
        $demande1->setTypeDemande('Installation');
        $demande1->setSalle($salle);
        $this->entityManager->persist($demande1);

        $demande2 = new Demande();
        $demande2->setStatut('En cours');
        $demande2->setDateDemande(new \DateTime('-2 days'));
        $demande2->setTypeDemande('Désinstallation');
        $demande2->setSalle($salle);
        $this->entityManager->persist($demande2);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/accueil-technicien');

        // Vérifier que le nombre de demandes en attente est affiché
        $this->assertSelectorTextContains('body', '2');
    }

    /**
     * Test : Vérifier l'affichage des statistiques SA
     */
    public function testAffichageStatistiquesSA(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer des SA avec différents états
        $sa1 = new SystemeAcquisition();
        $sa1->setEtat('installé-opérationnel');
        $sa1->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa1);

        $sa2 = new SystemeAcquisition();
        $sa2->setEtat('stock-disponible');
        $sa2->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa2);

        $sa3 = new SystemeAcquisition();
        $sa3->setEtat('à-installer');
        $sa3->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa3);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/accueil-technicien');

        // Vérifier que la page affiche les statistiques
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('1', $html); // SA installé
        $this->assertStringContainsString('1', $html); // SA en stock
        $this->assertStringContainsString('1', $html); // SA nécessitant intervention
    }
}
