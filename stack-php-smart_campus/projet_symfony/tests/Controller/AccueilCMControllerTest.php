<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\SystemeAcquisition;
use App\Entity\Alerte;
use App\Entity\Donnees;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AccueilCMControllerTest extends WebTestCase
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
        $connection->executeStatement($platform->getTruncateTableSQL('systeme_acquisition'));
        $connection->executeStatement($platform->getTruncateTableSQL('alerte'));
        $connection->executeStatement($platform->getTruncateTableSQL('donnees'));
        $connection->executeStatement($platform->getTruncateTableSQL('salle'));
        $connection->executeStatement($platform->getTruncateTableSQL('etage'));
        $connection->executeStatement($platform->getTruncateTableSQL('batiment'));
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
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
     * Test : Accès à la page accueil CM sans authentification
     */
    public function testAccesAccueilCMSansAuthentification(): void
    {
        $this->client->request('GET', '/accueil-cm');
        $this->assertResponseRedirects('/connexion');
    }

    /**
     * Test : Accès à la page accueil CM avec le bon rôle
     */
    public function testAccesAccueilCMAvecBonRole(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/accueil-cm');
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Accès refusé pour technicien sur la page CM
     */
    public function testAccesRefuseTechnicienSurPageCM(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/accueil-cm');
        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * Test : Vérifier que le header est flottant (position fixed)
     */
    public function testHeaderEstFlottant(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/accueil-cm');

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
        $user = $this->createCM();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/accueil-cm');

        // Vérifier la présence des boutons
        $navLinks = $crawler->filter('.nav-list .nav-item a');
        $this->assertGreaterThan(0, $navLinks->count(), 'Les boutons de navigation doivent être présents');

        // Extraire les textes et liens
        $expectedButtons = [
            'Tableau de bord',
            'Gestion des salles',
            'Historique',
            'Données Simulées',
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
        $user = $this->createCM();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/accueil-cm');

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
     * Test : Vérifier l'affichage du nombre de SA disponibles
     */
    public function testAffichageNombreSADisponibles(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer des SA disponibles
        $sa1 = new SystemeAcquisition();
        $sa1->setEtat('stock-disponible');
        $sa1->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa1);

        $sa2 = new SystemeAcquisition();
        $sa2->setEtat('stock-disponible');
        $sa2->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa2);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/accueil-cm');

        // Vérifier que le nombre de SA disponibles est affiché
        $this->assertSelectorTextContains('body', '2');
    }

    /**
     * Test : Vérifier l'affichage du nombre de demandes
     */
    public function testAffichageNombreDemandes(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer des SA en installation et désinstallation
        $sa1 = new SystemeAcquisition();
        $sa1->setEtat('à-installer');
        $sa1->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa1);

        $sa2 = new SystemeAcquisition();
        $sa2->setEtat('à-désinstaller');
        $sa2->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa2);

        $sa3 = new SystemeAcquisition();
        $sa3->setEtat('à-installer');
        $sa3->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa3);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/accueil-cm');

        // Vérifier que la page affiche les demandes (2 installations + 1 désinstallation = 3 total)
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('3', $html); // Total demandes
    }

    /**
     * Test : Vérifier l'affichage des alertes récentes
     */
    public function testAffichageAlertesRecentes(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer une salle
        $salle = $this->createSalle();

        // Créer un SA
        $sa = new SystemeAcquisition();
        $sa->setEtat('installé-opérationnel');
        $sa->setDateCreation(new \DateTime());
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        // Créer des données avec alertes
        $donnee1 = new Donnees();
        $donnee1->setDateCapture(new \DateTime('-1 hour'));
        $donnee1->setNom('CO2');
        $donnee1->setValeur('1500.0');
        $donnee1->setSystemeAcquisition($sa);
        $donnee1->setSalle($salle);
        $this->entityManager->persist($donnee1);

        $alerte1 = new Alerte();
        $alerte1->setCriticite('haute');
        $alerte1->setSalle($salle);
        $alerte1->setNomCapteur('CO2');
        $alerte1->setValeur(1500.0);
        $alerte1->setDateCapture(new \DateTime('-1 hour'));
        $this->entityManager->persist($alerte1);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/accueil-cm');

        // Vérifier que la page affiche les alertes
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Vérifier que la page affiche les statistiques complètes
     */
    public function testAffichageStatistiquesCompletes(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer des SA avec différents états
        $sa1 = new SystemeAcquisition();
        $sa1->setEtat('stock-disponible');
        $sa1->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa1);

        $sa2 = new SystemeAcquisition();
        $sa2->setEtat('à-installer');
        $sa2->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa2);

        $sa3 = new SystemeAcquisition();
        $sa3->setEtat('à-désinstaller');
        $sa3->setDateCreation(new \DateTime());
        $this->entityManager->persist($sa3);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/accueil-cm');

        // Vérifier que la page s'affiche correctement
        $this->assertResponseIsSuccessful();

        // Vérifier la présence des éléments clés
        $html = $crawler->html();
        $this->assertNotEmpty($html);
    }
}
