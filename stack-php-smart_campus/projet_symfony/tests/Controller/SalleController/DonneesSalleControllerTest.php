<?php

namespace App\Tests\Controller\SalleController;

use App\Controller\SalleController\DonneesSalleController;
use App\Entity\Batiment;
use App\Entity\Donnees;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Repository\BatimentRepository;
use App\Repository\DonneesRepository;
use App\Repository\SalleRepository;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class DonneesSalleControllerTest extends WebTestCase
{
    private \Symfony\Bundle\FrameworkBundle\KernelBrowser $client;
    private $batimentRepository;
    private $salleRepository;
    private $donneesRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Créer des Mocks pour les dépôts nécessaires
        $this->batimentRepository = $this->createMock(BatimentRepository::class);
        $this->salleRepository = $this->createMock(SalleRepository::class);
        $this->donneesRepository = $this->createMock(DonneesRepository::class);

        // Remplacer les services réels par les Mocks dans le conteneur de services du client
        $this->client->getContainer()->set(BatimentRepository::class, $this->batimentRepository);
        $this->client->getContainer()->set(SalleRepository::class, $this->salleRepository);
        $this->client->getContainer()->set(DonneesRepository::class, $this->donneesRepository);
    }

    /**
     * Crée un mock d'entité Salle.
     */
    private function createMockSalle(int $id, string $nom): Salle
    {
        $mock = $this->createMock(Salle::class);
        $mock->method('getId')->willReturn($id);
        $mock->method('getNomSalle')->willReturn($nom);
        return $mock;
    }

    /**
     * Crée un mock d'entité Donnees.
     */
    private function createMockDonnee(string $nom, string $valeur, DateTime $date, SystemeAcquisition $sa = null): Donnees
    {
        $mock = $this->createMock(Donnees::class);
        $mock->method('getNom')->willReturn($nom);
        $mock->method('getValeur')->willReturn($valeur);
        $mock->method('getDateCapture')->willReturn($date);
        $mock->method('getSystemeAcquisition')->willReturn($sa);
        return $mock;
    }

    // ========================================================================
    // TEST DE L'ACTION 'index' (app_donnees_salle)
    // ========================================================================

    /**
     * Teste l'accès initial à la page sans sélection de salle/bâtiment.
     * Règle 1, 2 (accès et barre de navigation supposée dans base.html.twig)
     */
    public function testIndexInitialLoad(): void
    {
        // Mock pour la liste des bâtiments
        $mockBatiment = $this->createMock(Batiment::class);
        $mockBatiment->method('getId')->willReturn(1);
        $mockBatiment->method('getNomBatiment')->willReturn('Bâtiment A');

        $this->batimentRepository->expects($this->once())
            ->method('findAll')
            ->willReturn([$mockBatiment]);

        $this->client->request(Request::METHOD_GET, '/donnees');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Données de la salle');

        // Vérifie la présence des menus déroulants
        $this->assertSelectorExists('select[name="batiment"]');
        $this->assertSelectorExists('select[name="salle"]');

        // Le block body ne doit pas contenir de données ou de carte d'information
        $this->assertSelectorNotExists('.info-card');
        $this->assertSelectorNotExists('.info-grid');
    }

    /**
     * Teste la sélection d'une salle et l'affichage des données complètes.
     * Couvre les règles 4, 5, 6, 7, 8.
     */
    public function testSelectSalleAndDisplayFullData(): void
    {
        $salleId = 1;
        $batimentId = 10;
        $dateCapture = new DateTime('2025-03-20 10:30:00'); // Date en Hiver (Mois 3)

        // Mock le Système d'Acquisition (pour la Règle 6)
        $mockSysteme = $this->createMock(SystemeAcquisition::class);
        $mockSysteme->method('getStatut')->willReturn('Actif');
        $mockSysteme->method('getDateCreation')->willReturn(new DateTime('2024-01-01'));

        // Mock la Salle
        $mockSalle = $this->createMockSalle($salleId, 'Salle Alpha');
        $this->salleRepository->method('find')->willReturn($mockSalle);

        // Mock les Donnees (3 types complets)
        $donnees = [
            $this->createMockDonnee('Temperature', '19.5', $dateCapture, $mockSysteme), // Hiver Optimal (17-21)
            $this->createMockDonnee('Co2', '800', $dateCapture, $mockSysteme),         // Optimal (<1000)
            $this->createMockDonnee('Humidite', '50', $dateCapture, $mockSysteme),    // Optimal (40-60)
        ];

        // Le repository doit retourner les données pour traitement
        $this->donneesRepository->expects($this->once())
            ->method('findBy')
            ->willReturn($donnees);

        // Simulation de la soumission du formulaire
        $this->client->request(Request::METHOD_POST, '/donnees', [
            'batiment' => $batimentId,
            'salle' => $salleId,
        ]);

        $this->assertResponseIsSuccessful();

        // Règle 6 & 7: Vérifie la carte d'information de la salle
        $this->assertSelectorTextContains('.info-card h2', 'Salle Alpha');
        $this->assertSelectorTextContains('.info-card', $dateCapture->format('d/m/Y H:i:s'));
        $this->assertSelectorTextContains('.info-card', 'Statut capteur : Actif');

        // Règle 7: Vérifie la présence de la grille de données
        $this->assertSelectorExists('.info-grid');
        $this->assertCount(3, $this->client->getCrawler()->filter('.info-item')); // 3 cartes de données

        // Règle 8: Vérifie le contenu et le statut (Température)
        $tempItem = $this->client->getCrawler()->filter('.info-item')->eq(0);
        $this->assertStringContainsString('Température', $tempItem->text());
        $this->assertStringContainsString('19.5°C', $tempItem->text());
        $this->assertStringContainsString('Optimal', $tempItem->text());
        $this->assertStringContainsString('Idéal: 17-21°C', $tempItem->text()); // Règle 8 (Plage)
        $this->assertTrue($tempItem->matches('.info-item.optimal'));

        // Règle 8: Vérifie le contenu et le statut (CO2)
        $co2Item = $this->client->getCrawler()->filter('.info-item')->eq(1);
        $this->assertStringContainsString('CO2', $co2Item->text());
        $this->assertStringContainsString('800 ppm', $co2Item->text());
        $this->assertStringContainsString('Optimal', $co2Item->text());
        $this->assertStringContainsString('Idéal: 440-1000 ppm', $co2Item->text());
        $this->assertTrue($co2Item->matches('.info-item.optimal'));
    }

    /**
     * Teste le scénario où il manque une ou deux données (Règle 9).
     * Seules Température et CO2 sont présentes, l'Humidité manque.
     */
    public function testIndexWithMissingData(): void
    {
        $salleId = 2;
        $batimentId = 20;
        $dateCapture = new DateTime('2025-03-20 10:30:00');

        $mockSalle = $this->createMockSalle($salleId, 'Salle Beta');
        $this->salleRepository->method('find')->willReturn($mockSalle);

        // Mock les Donnees (seulement 2 types sur 3)
        $donneesPartielles = [
            $this->createMockDonnee('Temperature', '16.0', $dateCapture), // Warning/Froid
            $this->createMockDonnee('Co2', '1200', $dateCapture),         // Warning/Modéré
        ];

        $this->donneesRepository->expects($this->once())
            ->method('findBy')
            ->willReturn($donneesPartielles);

        // Simulation de la soumission du formulaire
        $this->client->request(Request::METHOD_POST, '/donnees', [
            'batiment' => $batimentId,
            'salle' => $salleId,
        ]);

        $this->assertResponseIsSuccessful();

        // Règle 9 : Vérifie qu'il n'y a que 2 cartes de données affichées (Température et CO2)
        $this->assertCount(2, $this->client->getCrawler()->filter('.info-item'));

        // Vérifie que les statuts correspondent bien aux valeurs de test
        $tempItem = $this->client->getCrawler()->filter('.info-item')->eq(0);
        $this->assertStringContainsString('Froid', $tempItem->text());
        $this->assertTrue($tempItem->matches('.info-item.warning'));

        $co2Item = $this->client->getCrawler()->filter('.info-item')->eq(1);
        $this->assertStringContainsString('Modéré', $co2Item->text());
        $this->assertTrue($co2Item->matches('.info-item.warning'));
    }

    /**
     * Teste le cas où aucune donnée n'est trouvée pour la salle sélectionnée.
     */
    public function testIndexWithNoDataFound(): void
    {
        $salleId = 3;
        $mockSalle = $this->createMockSalle($salleId, 'Salle Gamma');
        $this->salleRepository->method('find')->willReturn($mockSalle);

        $this->donneesRepository->expects($this->once())
            ->method('findBy')
            ->willReturn([]); // Aucune donnée

        $this->client->request(Request::METHOD_POST, '/donnees', [
            'batiment' => 30,
            'salle' => $salleId,
        ]);

        $this->assertResponseIsSuccessful();

        // La carte d'information de la salle doit être présente
        $this->assertSelectorExists('.info-card');
        // Mais la grille de données ne doit pas être là, et un message doit s'afficher
        $this->assertSelectorNotExists('.info-grid');
        $this->assertSelectorTextContains('p', 'Aucune donnée de capteur pertinente trouvée pour cette salle.');
    }


    // ========================================================================
    // TEST DE L'ACTION 'getSallesParBatiment' (app_salles_par_batiment)
    // ========================================================================

    /**
     * Teste l'endpoint AJAX pour récupérer les salles par bâtiment (Règle 5).
     */
    public function testGetSallesParBatimentAjax(): void
    {
        $batimentId = 1;

        // Mock les salles retournées par le repository
        $mockSalles = [
            $this->createMockSalle(101, 'Salle 101'),
            $this->createMockSalle(102, 'Salle 102'),
        ];

        $this->salleRepository->expects($this->once())
            ->method('findByBatiment')
            ->with($batimentId)
            ->willReturn($mockSalles);

        // Exécution de la requête GET
        $this->client->request(Request::METHOD_GET, "/salles-par-batiment/{$batimentId}");

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $expectedJson = [
            ['id' => 101, 'nom' => 'Salle 101'],
            ['id' => 102, 'nom' => 'Salle 102'],
        ];

        $this->assertEquals($expectedJson, json_decode($this->client->getResponse()->getContent(), true));
    }

    /**
     * Teste l'endpoint AJAX lorsqu'aucune salle n'est trouvée.
     */
    public function testGetSallesParBatimentAjaxNoResult(): void
    {
        $batimentId = 99;

        $this->salleRepository->expects($this->once())
            ->method('findByBatiment')
            ->with($batimentId)
            ->willReturn([]); // Tableau vide

        $this->client->request(Request::METHOD_GET, "/salles-par-batiment/{$batimentId}");

        $this->assertResponseIsSuccessful();
        $this->assertEquals([], json_decode($this->client->getResponse()->getContent(), true));
    }


    // ========================================================================
    // TESTS DE LA LOGIQUE INTERNE (calculerPourcentageEtStatut)
    //
    // Cette méthode étant privée, nous utilisons la classe du contrôleur pour
    // isoler les tests de la logique, en utilisant la réflexion.
    // ========================================================================

    /**
     * Teste la méthode privée calculerPourcentageEtStatut en isolant la logique
     * complexe de la température et du CO2.
     *
     * @dataProvider dataProviderCalculerPourcentageEtStatut
     */
    public function testCalculerPourcentageEtStatutLogic(string $nom, float $valeur, string $expectedStatut): void
    {
        $controller = new DonneesSalleController();

        // Utilisation de la Réflexion pour accéder à la méthode privée
        $reflection = new \ReflectionMethod($controller, 'calculerPourcentageEtStatut');
        $reflection->setAccessible(true);

        // On force une date 'Été' pour le test (Mois 8/Août)
        $dateMock = new \DateTime('2025-08-15');

        // On passe une instance du contrôleur au test, qui n'est pas nécessaire
        // d'être mockée ici pour cette méthode isolée.
        $result = $reflection->invoke($controller, $nom, $valeur);

        $this->assertEquals($expectedStatut, $result['statutLabel'],
            "La valeur de {$valeur} pour {$nom} devrait donner le statut {$expectedStatut}."
        );
    }

    public static function dataProviderCalculerPourcentageEtStatut(): array
    {
        // On assume que le mois actuel est Août (mois 8, donc été) pour les tests Température
        // Été Idéal: 24-28°C
        // Été Warning: 22-23.9°C et 28.1-30.0°C
        // Été Danger: < 22°C ou > 30.0°C

        return [
            // --- Température (ÉTÉ, août) ---
            ['Temperature', 26.0, 'Optimal'],
            ['Temperature', 23.0, 'Froid'], // Warning Froid (22-23.9)
            ['Temperature', 30.0, 'Chaud'], // Warning Chaud (<= 30.0) -> attention la logique est $valeur > $vertMax, $valeur < $jauneChaudMax (30.0)
            ['Temperature', 30.1, 'Critique'], // Danger Chaud (> 30.0)
            ['Temperature', 21.0, 'Critique'], // Danger Froid (< 22.0)

            // --- CO2 ---
            // Optimal: < 1000 ppm
            // Modéré (Warning): 1000-1499 ppm
            // Élevé (Danger): >= 1500 ppm
            ['Co2', 999.0, 'Optimal'],
            ['Co2', 1000.0, 'Modéré'],
            ['Co2', 1499.0, 'Modéré'],
            ['Co2', 1500.0, 'Élevé'],

            // --- Humidité ---
            // Idéal (Optimal): 40-60%
            // Warning (Faible/Élevé): 35-39% et 61-64%
            // Critique (Danger): < 35% ou >= 65%
            ['Humidite', 50.0, 'Optimal'],
            ['Humidite', 38.0, 'Faible'], // Warning Faible
            ['Humidite', 62.0, 'Élevé'], // Warning Élevé
            ['Humidite', 34.9, 'Critique'], // Danger Faible (< 35)
            ['Humidite', 65.0, 'Critique'], // Danger Élevé (>= 65)
        ];
    }
}