<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Entity\Donnees;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class HistoriqueControllerTest extends WebTestCase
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
        $connection->executeStatement($platform->getTruncateTableSQL('donnees'));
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
     * Test : Affichage page historique
     */
    public function testAffichagePageHistorique(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/historique');
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Affichage liste des bâtiments
     */
    public function testAffichageListeBatiments(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer quelques bâtiments
        $batiment1 = new Batiment();
        $batiment1->setNomBatiment('Bâtiment A');
        $batiment1->setNombreEtage(3);
        $batiment1->setNombreSalle(10);
        $batiment1->setAdresse('123 Rue A');
        $batiment1->setVille('Ville A');
        $batiment1->setCodePostal('11111');
        $this->entityManager->persist($batiment1);

        $batiment2 = new Batiment();
        $batiment2->setNomBatiment('Bâtiment B');
        $batiment2->setNombreEtage(2);
        $batiment2->setNombreSalle(8);
        $batiment2->setAdresse('456 Rue B');
        $batiment2->setVille('Ville B');
        $batiment2->setCodePostal('22222');
        $this->entityManager->persist($batiment2);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique');
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('Bâtiment A', $html);
        $this->assertStringContainsString('Bâtiment B', $html);
    }

    /**
     * Test : Filtrage par bâtiment affiche les salles
     */
    public function testFiltrageBatimentAfficheSalles(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer structure complète
        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('A101');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);

        // Créer un SA pour la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId()
        ]);

        $this->assertResponseIsSuccessful();
        // Vérifier que le select des salles existe dans le formulaire
        $this->assertSelectorExists('select#salle');
    }

    /**
     * Test : Affichage données avec filtres complets
     */
    public function testAffichageDonneesAvecFiltresComplets(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer structure complète
        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('A101');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);

        // Créer un SA pour la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        // Créer quelques données
        $donnee1 = new Donnees();
        $donnee1->setNom('temperature');
        $donnee1->setValeur('22.5');
        $donnee1->setDateCapture(new \DateTime('2024-01-15 10:00:00'));
        $donnee1->setSalle($salle);
        $donnee1->setSystemeAcquisition($sa);
        $this->entityManager->persist($donnee1);

        $donnee2 = new Donnees();
        $donnee2->setNom('co2');
        $donnee2->setValeur('850');
        $donnee2->setDateCapture(new \DateTime('2024-01-15 10:15:00'));
        $donnee2->setSalle($salle);
        $donnee2->setSystemeAcquisition($sa);
        $this->entityManager->persist($donnee2);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2024-01-15',
            'date_fin' => '2024-01-16'
        ]);

        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Filtrage données température
     */
    public function testFiltrageDonneesTemperature(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer structure
        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('A101');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);

        // Créer un SA pour la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        // Créer données température
        for ($i = 0; $i < 5; $i++) {
            $donnee = new Donnees();
            $donnee->setNom('temperature');
            $donnee->setValeur((20 + $i) . '.0');
            $donnee->setDateCapture(new \DateTime('2024-01-15 10:' . ($i * 10) . ':00'));
            $donnee->setSalle($salle);
            $donnee->setSystemeAcquisition($sa);
            $this->entityManager->persist($donnee);
        }

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2024-01-15',
            'date_fin' => '2024-01-16'
        ]);

        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Filtrage données CO2
     */
    public function testFiltrageDonneesCO2(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer structure
        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('A101');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);

        // Créer un SA pour la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        // Créer données CO2
        for ($i = 0; $i < 5; $i++) {
            $donnee = new Donnees();
            $donnee->setNom('co2');
            $donnee->setValeur((800 + ($i * 50)) . '');
            $donnee->setDateCapture(new \DateTime('2024-01-15 10:' . ($i * 10) . ':00'));
            $donnee->setSalle($salle);
            $donnee->setSystemeAcquisition($sa);
            $this->entityManager->persist($donnee);
        }

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2024-01-15',
            'date_fin' => '2024-01-16'
        ]);

        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Filtrage données humidité
     */
    public function testFiltrageDonneesHumidite(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer structure
        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('A101');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);

        // Créer un SA pour la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        // Créer données humidité
        for ($i = 0; $i < 5; $i++) {
            $donnee = new Donnees();
            $donnee->setNom('humidite');
            $donnee->setValeur((40 + $i) . '.0');
            $donnee->setDateCapture(new \DateTime('2024-01-15 10:' . ($i * 10) . ':00'));
            $donnee->setSalle($salle);
            $donnee->setSystemeAcquisition($sa);
            $this->entityManager->persist($donnee);
        }

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2024-01-15',
            'date_fin' => '2024-01-16'
        ]);

        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Page sans filtre salle
     */
    public function testPageSansFiltreSalle(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId()
        ]);

        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Page sans filtre batiment
     */
    public function testPageSansFiltreBatiment(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/historique');
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Données triées par date
     */
    public function testDonneesTrieesParDate(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer structure
        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('A101');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);

        // Créer un SA pour la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        // Créer données dans le désordre
        $donnee2 = new Donnees();
        $donnee2->setNom('temperature');
        $donnee2->setValeur('22.0');
        $donnee2->setDateCapture(new \DateTime('2024-01-15 10:20:00'));
        $donnee2->setSalle($salle);
        $donnee2->setSystemeAcquisition($sa);
        $this->entityManager->persist($donnee2);

        $donnee1 = new Donnees();
        $donnee1->setNom('temperature');
        $donnee1->setValeur('21.0');
        $donnee1->setDateCapture(new \DateTime('2024-01-15 10:00:00'));
        $donnee1->setSalle($salle);
        $donnee1->setSystemeAcquisition($sa);
        $this->entityManager->persist($donnee1);

        $this->entityManager->flush();

        // Vérifier l'ordre dans la base
        $donnees = $this->entityManager->getRepository(Donnees::class)
            ->createQueryBuilder('d')
            ->where('d.salle = :salle')
            ->setParameter('salle', $salle)
            ->orderBy('d.dateCapture', 'ASC')
            ->getQuery()
            ->getResult();

        $this->assertCount(2, $donnees);
        $this->assertEquals('21.0', $donnees[0]->getValeur());
        $this->assertEquals('22.0', $donnees[1]->getValeur());
    }

    /**
     * Test : Format JSON pour température
     */
    public function testFormatJsonTemperature(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer structure
        $batiment = new Batiment();
        $batiment->setNomBatiment('Bâtiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('A101');
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);

        // Créer un SA pour la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        $donnee = new Donnees();
        $donnee->setNom('temperature');
        $donnee->setValeur('21.5');
        $donnee->setDateCapture(new \DateTime('2024-01-15 10:00:00'));
        $donnee->setSalle($salle);
        $donnee->setSystemeAcquisition($sa);
        $this->entityManager->persist($donnee);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2024-01-15',
            'date_fin' => '2024-01-16'
        ]);

        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        // Vérifier que les données JSON sont présentes dans le HTML
        $this->assertStringContainsString('donneesTemperature', $html);
    }
}
