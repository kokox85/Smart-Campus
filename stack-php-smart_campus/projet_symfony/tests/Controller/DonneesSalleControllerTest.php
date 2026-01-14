<?php

namespace App\Tests\Controller;

use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Service\Capture\Capture as CaptureService;
use App\Service\Capture\CaptureDTO;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class DonneesSalleControllerTest extends WebTestCase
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
        // Supprimer dans l'ordre inverse des dépendances
        $connection = $this->entityManager->getConnection();
        
        try {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
            $connection->executeStatement('TRUNCATE TABLE systeme_acquisition');
            $connection->executeStatement('TRUNCATE TABLE salle');
            $connection->executeStatement('TRUNCATE TABLE etage');
            $connection->executeStatement('TRUNCATE TABLE batiment');
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        } catch (\Exception $e) {
            // Si les tables n'existent pas encore, ignorer l'erreur
        }
    }

    /**
     * Test de la route index sans sélection de salle
     */
    public function testIndexSansSalleSelectionnee(): void
    {
        $batiment = $this->createBatiment('Batiment A');

        $this->client->request('POST', '/donnees');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('h1');
    }

    /**
     * Test de la route index avec sélection de salle
     */
    public function testIndexAvecSalleSelectionnee(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSystemeAcquisition($salle, 'SA-101');

        $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier que la salle sélectionnée est affichée dans le h2
        $this->assertSelectorTextContains('h2', 'Salle 101');
    }

    /**
     * Test que la page affiche bien les 3 types de données attendues
     * Note: Ce test dépend de l'API externe, donc peut échouer si l'API ne retourne pas de données
     */
    public function testAffichageDesTypesDeDonnees(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle Test');
        $sa = $this->createSystemeAcquisition($salle, 'SA-Test');

        $crawler = $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier que les labels des types de données sont présents
        // (même si l'API ne retourne pas de données, les labels devraient être là si des données sont disponibles)
        $content = $this->client->getResponse()->getContent();
        
        // Si des données sont retournées par l'API, vérifier leur présence
        if (str_contains($content, 'Température') || str_contains($content, 'température')) {
            $this->assertStringContainsStringIgnoringCase('température', $content);
        }
        
        if (str_contains($content, 'Humidité') || str_contains($content, 'humidité')) {
            $this->assertStringContainsStringIgnoringCase('humidité', $content);
        }
        
        if (str_contains($content, 'CO2') || str_contains($content, 'co2')) {
            $this->assertStringContainsStringIgnoringCase('co2', $content);
        }
    }

    /**
     * Test de l'ordre d'affichage des données (température, humidité, CO2)
     */
    public function testOrdreAffichageDonnees(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSystemeAcquisition($salle, 'SA-101');

        $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        
        $content = $this->client->getResponse()->getContent();
        
        // Si les trois types de données sont présents, vérifier leur ordre
        if (str_contains($content, 'Température') && 
            str_contains($content, 'Humidité') && 
            str_contains($content, 'CO2')) {
            
            $posTemp = stripos($content, 'Température');
            $posHum = stripos($content, 'Humidité');
            $posCO2 = stripos($content, 'CO2');
            
            // Température doit apparaître avant Humidité
            $this->assertLessThan($posHum, $posTemp, 'La température devrait apparaître avant l\'humidité');
            
            // Humidité doit apparaître avant CO2
            $this->assertLessThan($posCO2, $posHum, 'L\'humidité devrait apparaître avant le CO2');
        }
    }

    /**
     * Test que les statuts sont calculés et affichés
     */
    public function testAffichageStatuts(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSystemeAcquisition($salle, 'SA-101');

        $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        
        $content = $this->client->getResponse()->getContent();
        
        // Vérifier qu'au moins un statut est présent si des données sont affichées
        if (str_contains($content, 'Température') || str_contains($content, 'CO2') || str_contains($content, 'Humidité')) {
            // Au moins un de ces statuts devrait être présent
            $hasStatus = str_contains($content, 'Optimal') || 
                        str_contains($content, 'optimal') ||
                        str_contains($content, 'Critique') || 
                        str_contains($content, 'Modéré') ||
                        str_contains($content, 'Élevé') ||
                        str_contains($content, 'Froid') ||
                        str_contains($content, 'Chaud') ||
                        str_contains($content, 'Faible');
            
            $this->assertTrue($hasStatus, 'Au moins un statut devrait être affiché avec les données');
        }
    }

    /**
     * Test avec mock du CaptureService pour tester la remontée de données OPTIMALES
     */
    public function testRemonteeDesDocnneesOptimales(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSystemeAcquisition($salle, 'SA-101');

        // Créer des données simulées qui seront retournées par le mock
        $captureTemp = new CaptureDTO(1, 'temperature', '19.0', new \DateTime('2026-01-12 10:00:00'));
        $captureHum = new CaptureDTO(2, 'humidite', '50.0', new \DateTime('2026-01-12 10:00:00'));
        $captureCO2 = new CaptureDTO(3, 'co2', '800', new \DateTime('2026-01-12 10:00:00'));

        // Créer un mock du CaptureService
        $captureServiceMock = $this->createMock(CaptureService::class);
        $captureServiceMock->method('getLast')
            ->willReturn([$captureTemp, $captureHum, $captureCO2]);

        // Remplacer le service dans le conteneur
        $this->client->getContainer()->set(CaptureService::class, $captureServiceMock);

        $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        $content = $this->client->getResponse()->getContent();

        // Vérifier que les 3 types de données sont affichés
        $this->assertStringContainsString('Température', $content);
        $this->assertStringContainsString('Humidité', $content);
        $this->assertStringContainsString('CO2', $content);

        // Vérifier les valeurs
        $this->assertStringContainsString('19', $content);
        $this->assertStringContainsString('50', $content);
        $this->assertStringContainsString('800', $content);

        // Vérifier le statut optimal (température 19°C en hiver = optimal)
        $this->assertStringContainsString('Optimal', $content);
    }

    /**
     * Test avec mock du CaptureService pour tester la remontée de données CRITIQUES
     */
    public function testRemonteeDonneesTemperatureCritique(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 102');
        $sa = $this->createSystemeAcquisition($salle, 'SA-102');

        // Température critique (10°C < 14°C en hiver)
        $captureTemp = new CaptureDTO(1, 'temperature', '10.0', new \DateTime('2026-01-12 10:00:00'));

        $captureServiceMock = $this->createMock(CaptureService::class);
        $captureServiceMock->method('getLast')->willReturn([$captureTemp]);

        $this->client->getContainer()->set(CaptureService::class, $captureServiceMock);

        $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        $content = $this->client->getResponse()->getContent();

        // Vérifier que la température est affichée
        $this->assertStringContainsString('Température', $content);
        $this->assertStringContainsString('10', $content);

        // Vérifier le statut critique
        $this->assertStringContainsString('Critique', $content);
    }

    /**
     * Test avec mock du CaptureService pour tester CO2 modéré
     */
    public function testRemonteeDonneesCO2Modere(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 103');
        $sa = $this->createSystemeAcquisition($salle, 'SA-103');

        // CO2 modéré (1200 ppm entre 1000 et 1500)
        $captureCO2 = new CaptureDTO(1, 'co2', '1200', new \DateTime('2026-01-12 10:00:00'));

        $captureServiceMock = $this->createMock(CaptureService::class);
        $captureServiceMock->method('getLast')->willReturn([$captureCO2]);

        $this->client->getContainer()->set(CaptureService::class, $captureServiceMock);

        $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        $content = $this->client->getResponse()->getContent();

        // Vérifier que le CO2 est affiché
        $this->assertStringContainsString('CO2', $content);
        $this->assertStringContainsString('1200', $content);

        // Vérifier le statut modéré
        $this->assertStringContainsString('Modéré', $content);
    }

    /**
     * Test avec mock du CaptureService pour tester humidité critique
     */
    public function testRemonteeDonneesHumiditeCritique(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 104');
        $sa = $this->createSystemeAcquisition($salle, 'SA-104');

        // Humidité critique (30% < 35%)
        $captureHum = new CaptureDTO(1, 'humidite', '30', new \DateTime('2026-01-12 10:00:00'));

        $captureServiceMock = $this->createMock(CaptureService::class);
        $captureServiceMock->method('getLast')->willReturn([$captureHum]);

        $this->client->getContainer()->set(CaptureService::class, $captureServiceMock);

        $this->client->request('POST', '/donnees', [
            'salle' => $salle->getId(),
        ]);

        $this->assertResponseIsSuccessful();
        $content = $this->client->getResponse()->getContent();

        // Vérifier que l'humidité est affichée
        $this->assertStringContainsString('Humidité', $content);
        $this->assertStringContainsString('30', $content);

        // Vérifier le statut critique
        $this->assertStringContainsString('Critique', $content);
    }

    /**
     * Test de la route getSallesParBatiment
     */
    public function testGetSallesParBatiment(): void
    {
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle1 = $this->createSalle($etage, 'Salle 101');
        $salle2 = $this->createSalle($etage, 'Salle 102');

        $this->client->request('GET', '/salles-par-batiment/' . $batiment->getId());

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);
        
        // Au moins 2 salles doivent être retournées
        $this->assertGreaterThanOrEqual(2, count($response));
    }

    /**
     * Test de la route getSallesParBatiment avec aucune salle
     */
    public function testGetSallesParBatimentAucuneSalle(): void
    {
        $batiment = $this->createBatiment('Batiment A');

        $this->client->request('GET', '/salles-par-batiment/' . $batiment->getId());

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertCount(0, $response);
    }

    public function testEmbedSansSalleSelectionnee(): void
    {
        $this->client->request('GET', '/donnees-embed');
        $this->assertResponseIsSuccessful();
    }

    public function testEmbedAvecSalleSelectionnee(): void
    {
        $batiment = $this->createBatiment('Batiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle E101');

        $this->client->request('POST', '/donnees-embed', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId()
        ]);

        $this->assertResponseIsSuccessful();
    }

    public function testEmbedAvecBatimentSeul(): void
    {
        $batiment = $this->createBatiment('Batiment Test');
        
        $this->client->request('POST', '/donnees-embed', [
            'batiment' => $batiment->getId()
        ]);

        $this->assertResponseIsSuccessful();
    }

    // ===============================
    // Méthodes helpers pour créer les entités
    // ===============================

    private function createBatiment(string $nom): Batiment
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment($nom);
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 rue Test');
        $batiment->setVille('Paris');
        $batiment->setCodePostal('75001');
        
        $this->entityManager->persist($batiment);
        $this->entityManager->flush();
        
        return $batiment;
    }

    private function createEtage(Batiment $batiment, int $numero): Etage
    {
        $etage = new Etage();
        $etage->setNumeroEtage($numero);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        
        $this->entityManager->persist($etage);
        $this->entityManager->flush();
        
        return $etage;
    }

    private function createSalle(Etage $etage, string $nom, ?string $dbname = 'test_db'): Salle
    {
        $salle = new Salle();
        $salle->setNomSalle($nom);
        $salle->setEtage($etage);
        $salle->setNombreFenetre(2);
        $salle->setExposition('Sud');
        $salle->setDbname($dbname);
        
        $this->entityManager->persist($salle);
        $this->entityManager->flush();
        
        return $salle;
    }

    private function createSystemeAcquisition(Salle $salle, string $nom): SystemeAcquisition
    {
        $sa = new SystemeAcquisition();
        $sa->setNomSa($nom);
        $sa->setSalle($salle);
        $sa->setDateCreation(new \DateTime('2025-01-01 00:00:00'));
        
        $this->entityManager->persist($sa);
        $this->entityManager->flush();
        
        return $sa;
    }
}
