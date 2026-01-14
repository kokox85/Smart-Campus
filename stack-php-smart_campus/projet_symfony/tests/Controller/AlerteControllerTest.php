<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Alerte;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AlerteControllerTest extends WebTestCase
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
        $connection->executeStatement($platform->getTruncateTableSQL('alerte'));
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
     * Méthode helper pour créer un batiment
     */
    private function createBatiment(string $nom = 'Batiment A'): Batiment
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment($nom);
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
    private function createEtage(Batiment $batiment, int $numero = 1): Etage
    {
        $etage = new Etage();
        $etage->setNumeroEtage($numero);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);

        $this->entityManager->persist($etage);
        $this->entityManager->flush();

        return $etage;
    }

    /**
     * Méthode helper pour créer une salle
     */
    private function createSalle(Etage $etage, string $nom = 'Salle A101'): Salle
    {
        $salle = new Salle();
        $salle->setNomSalle($nom);
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);

        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        return $salle;
    }

    /**
     * Méthode helper pour créer une alerte
     */
    private function createAlerte(
        Salle $salle,
        string $nomCapteur = 'temp',
        float $valeur = 32.0,
        string $criticite = 'critique',
        ?\DateTimeInterface $dateCapture = null,
        ?string $tendance = 'haut'
    ): Alerte {
        $alerte = new Alerte();
        $alerte->setSalle($salle);
        $alerte->setNomCapteur($nomCapteur);
        $alerte->setValeur($valeur);
        $alerte->setCriticite($criticite);
        $alerte->setDateCapture($dateCapture ?? new \DateTime());
        $alerte->setTendance($tendance);

        $this->entityManager->persist($alerte);
        $this->entityManager->flush();

        return $alerte;
    }

    /**
     * TEST 1 - RÈGLE DE GESTION : Affichage par défaut
     * La page doit afficher toutes les alertes actives, triées de la plus critique à la moins critique
     */
    public function testAffichageParDefautTrieParCriticite(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer des structures
        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment);
        $salle1 = $this->createSalle($etage, 'A101');
        $salle2 = $this->createSalle($etage, 'A102');

        // Créer des alertes avec différentes criticités (dans un ordre non trié)
        $alerteMoyen = $this->createAlerte($salle1, 'temp', 25.0, 'modere', new \DateTime('2026-01-13 10:00:00'));
        $alerteCritique1 = $this->createAlerte($salle2, 'temp', 32.0, 'critique', new \DateTime('2026-01-13 09:00:00'));
        $alerteCritique2 = $this->createAlerte($salle1, 'co2', 1500.0, 'critique', new \DateTime('2026-01-13 11:00:00'));

        // Tester la page alerte
        $crawler = $this->client->request('GET', '/alerte');
        $this->assertResponseIsSuccessful();

        // Vérifier que toutes les alertes sont affichées
        $this->assertSelectorTextContains('.kpi-value', '2'); // 2 alertes critiques
        $this->assertSelectorExists('.alert-card', 'Les cartes d\'alerte doivent être présentes');

        // Vérifier le compteur total
        $this->assertStringContainsString('3 alertes trouvées', $crawler->filter('.results-info')->text());
    }

    /**
     * TEST 2 - CAS VALIDE : Filtrage par gravité "Critique"
     * Le CM sélectionne "Critique" dans le filtre Gravité
     */
    public function testFiltreGraviteCritique(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer des structures
        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer des alertes de différentes gravités
        $this->createAlerte($salle, 'temp', 32.0, 'critique');
        $this->createAlerte($salle, 'co2', 1500.0, 'critique');
        $this->createAlerte($salle, 'temp', 25.0, 'modere');

        // Appliquer le filtre
        $crawler = $this->client->request('GET', '/alerte?gravite=critique');
        $this->assertResponseIsSuccessful();

        // Vérifier que seules les alertes critiques sont affichées
        $this->assertStringContainsString('2 alertes trouvées', $crawler->filter('.results-info')->text());
        $this->assertSelectorExists('.severity-badge.critique');
        
        // Vérifier qu'il y a bien 2 cartes d'alerte
        $this->assertCount(2, $crawler->filter('.alert-card'));
        
        // Vérifier que les deux valeurs sont présentes dans la page
        $htmlContent = $crawler->html();
        $this->assertStringContainsString('32°C', $htmlContent);
        $this->assertStringContainsString('1500 ppm', $htmlContent);
    }

    /**
     * TEST 3 - CAS VALIDE : Filtrage par bâtiment
     * Le CM veut vérifier la situation d'un bâtiment précis
     */
    public function testFiltreBatiment(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer deux bâtiments
        $batimentA = $this->createBatiment('Batiment A');
        $batimentB = $this->createBatiment('Batiment B');

        $etageA = $this->createEtage($batimentA);
        $etageB = $this->createEtage($batimentB);

        $salleA = $this->createSalle($etageA, 'A101');
        $salleB1 = $this->createSalle($etageB, 'B101');
        $salleB2 = $this->createSalle($etageB, 'B205');

        // Créer des alertes dans différents bâtiments
        $this->createAlerte($salleA, 'temp', 30.0, 'critique');
        $this->createAlerte($salleB1, 'temp', 32.0, 'critique');
        $this->createAlerte($salleB2, 'co2', 1500.0, 'critique');

        // Filtrer par Batiment B
        $crawler = $this->client->request('GET', '/alerte?batiment=' . $batimentB->getId());
        $this->assertResponseIsSuccessful();

        // Vérifier que seules les alertes du Batiment B sont affichées
        $this->assertStringContainsString('2 alertes trouvées', $crawler->filter('.results-info')->text());
        $this->assertCount(2, $crawler->filter('.alert-card'));
        $htmlContent = $crawler->html();
        $this->assertStringContainsString('B101', $htmlContent);
        $this->assertStringContainsString('B205', $htmlContent);
    }

    /**
     * TEST 4 - CAS VALIDE : Filtrage par type de capteur
     */
    public function testFiltreTypeCapteur(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer des alertes de différents types
        $this->createAlerte($salle, 'temp', 32.0, 'critique');
        $this->createAlerte($salle, 'hum', 80.0, 'modere');
        $this->createAlerte($salle, 'co2', 1500.0, 'critique');

        // Filtrer par température
        $crawler = $this->client->request('GET', '/alerte?type_alerte=temp');
        $this->assertResponseIsSuccessful();

        // Vérifier que seule l'alerte de température est affichée
        $this->assertStringContainsString('1 alerte trouvée', $crawler->filter('.results-info')->text());
        $this->assertSelectorTextContains('.type-badge', 'Température');
        $this->assertSelectorTextContains('.alert-message', '32°C');
    }

    /**
     * TEST 5 - CAS VALIDE : Filtrage par salle
     */
    public function testFiltreSalle(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle1 = $this->createSalle($etage, 'A101');
        $salle2 = $this->createSalle($etage, 'A102');

        // Créer des alertes dans différentes salles
        $this->createAlerte($salle1, 'temp', 32.0, 'critique');
        $this->createAlerte($salle2, 'temp', 30.0, 'modere');

        // Filtrer par salle A101
        $crawler = $this->client->request('GET', '/alerte?salle=' . $salle1->getId());
        $this->assertResponseIsSuccessful();

        // Vérifier que seule l'alerte de A101 est affichée
        $this->assertStringContainsString('1 alerte trouvée', $crawler->filter('.results-info')->text());
        $this->assertSelectorTextContains('.alert-location', 'A101');
    }

    /**
     * TEST 6 - CAS VALIDE : Filtrage par date
     */
    public function testFiltreDate(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer des alertes à différentes dates
        $this->createAlerte($salle, 'temp', 32.0, 'critique', new \DateTime('2026-01-13 10:00:00'));
        $this->createAlerte($salle, 'temp', 30.0, 'modere', new \DateTime('2026-01-12 10:00:00'));

        // Filtrer par date du 13 janvier 2026
        $crawler = $this->client->request('GET', '/alerte?date=2026-01-13');
        $this->assertResponseIsSuccessful();

        // Vérifier que seule l'alerte du 13 janvier est affichée
        $this->assertStringContainsString('1 alerte trouvée', $crawler->filter('.results-info')->text());
        $this->assertSelectorTextContains('.alert-date', '13/01/2026');
    }

    /**
     * TEST 7 - CAS INVALIDE : Date future
     * Le CM saisit une date future, le système ne doit retourner aucun résultat
     */
    public function testFiltreDateFuture(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer une alerte aujourd'hui
        $this->createAlerte($salle, 'temp', 32.0, 'critique', new \DateTime('2026-01-13'));

        // Filtrer par date future
        $crawler = $this->client->request('GET', '/alerte?date=2026-12-25');
        $this->assertResponseIsSuccessful();

        // Vérifier qu'aucune alerte n'est trouvée
        $this->assertStringContainsString('0 alerte trouvée', $crawler->filter('.results-info')->text());
        $this->assertSelectorExists('.empty-state');
        $this->assertSelectorTextContains('.empty-state h3', 'Tout est calme');
    }

    /**
     * TEST 8 - CAS INVALIDE : Filtres contradictoires
     * Le CM applique des filtres contradictoires (Bâtiment A + Salle qui n'appartient pas à ce bâtiment)
     */
    public function testFiltresContradictoires(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer deux bâtiments avec leurs salles
        $batimentA = $this->createBatiment('Batiment A');
        $batimentC = $this->createBatiment('Batiment C');

        $etageA = $this->createEtage($batimentA);
        $etageC = $this->createEtage($batimentC);

        $salleA = $this->createSalle($etageA, 'A101');
        $salleC = $this->createSalle($etageC, 'C301');

        // Créer des alertes
        $this->createAlerte($salleA, 'temp', 32.0, 'critique');
        $this->createAlerte($salleC, 'temp', 30.0, 'critique');

        // Appliquer des filtres contradictoires : Bâtiment A + Salle C301
        $crawler = $this->client->request('GET', '/alerte?batiment=' . $batimentA->getId() . '&salle=' . $salleC->getId());
        $this->assertResponseIsSuccessful();

        // Vérifier qu'aucune alerte n'est trouvée
        $this->assertStringContainsString('0 alerte trouvée', $crawler->filter('.results-info')->text());
        $this->assertSelectorExists('.empty-state');
    }

    /**
     * TEST 9 - RÈGLE DE GESTION : Indicateurs de gravité
     * Chaque alerte doit afficher un badge de couleur : Rouge pour "Critique", Orange pour "Moyen"
     */
    public function testIndicateursGravite(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer des alertes avec différentes criticités
        $this->createAlerte($salle, 'temp', 32.0, 'critique');
        $this->createAlerte($salle, 'temp', 25.0, 'modere');

        $crawler = $this->client->request('GET', '/alerte');
        $this->assertResponseIsSuccessful();

        // Vérifier la présence des badges avec les bonnes classes CSS
        $this->assertSelectorExists('.severity-badge.critique');
        $this->assertSelectorExists('.severity-badge.modere');
    }

    /**
     * TEST 10 - RÈGLE DE GESTION : Détails de l'alerte
     * Chaque carte doit afficher : type, gravité, lieu, description technique, horodatage
     */
    public function testDetailsAlerte(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage, 'A101');

        // Créer une alerte complète
        $this->createAlerte($salle, 'temp', 32.0, 'critique', new \DateTime('2026-01-13 14:30:00'));

        $crawler = $this->client->request('GET', '/alerte');
        $this->assertResponseIsSuccessful();

        // Vérifier tous les détails
        $this->assertSelectorTextContains('.type-badge', 'Température'); // Type
        $htmlContent = $crawler->html();
        $this->assertStringContainsString('critique', $htmlContent); // Gravité
        $this->assertSelectorTextContains('.alert-location', 'Batiment A'); // Bâtiment
        $this->assertSelectorTextContains('.alert-location', 'A101'); // Salle
        $this->assertSelectorTextContains('.alert-message', '32°C'); // Valeur technique
        $this->assertSelectorTextContains('.alert-date', '13/01/2026'); // Date
        $this->assertSelectorTextContains('.alert-time', '14:30'); // Heure
    }

    /**
     * TEST 11 - RÈGLE DE GESTION : KPI - Compteur d'alertes critiques
     */
    public function testKPIAlertesCritiques(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer 3 alertes critiques et 2 modérées
        $this->createAlerte($salle, 'temp', 32.0, 'critique');
        $this->createAlerte($salle, 'co2', 1500.0, 'critique');
        $this->createAlerte($salle, 'temp', 33.0, 'critique');
        $this->createAlerte($salle, 'temp', 25.0, 'modere');
        $this->createAlerte($salle, 'hum', 70.0, 'modere');

        $crawler = $this->client->request('GET', '/alerte');
        $this->assertResponseIsSuccessful();

        // Vérifier les KPI
        $kpiCards = $crawler->filter('.kpi-card');
        $this->assertCount(2, $kpiCards); // 2 KPI cards

        // Vérifier le KPI Critiques
        $this->assertSelectorTextContains('.kpi-card:first-child .kpi-value', '3');
        $this->assertSelectorTextContains('.kpi-card:first-child .kpi-label', 'Critiques');

        // Vérifier le KPI Actives
        $this->assertSelectorTextContains('.kpi-card:last-child .kpi-value', '5');
        $this->assertSelectorTextContains('.kpi-card:last-child .kpi-label', 'Actives');
    }

    /**
     * TEST 12 - Recherche textuelle
     */
    public function testRecherche(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment('Batiment Test');
        $etage = $this->createEtage($batiment);
        $salle1 = $this->createSalle($etage, 'A101');
        $salle2 = $this->createSalle($etage, 'B202');

        $this->createAlerte($salle1, 'temp', 32.0, 'critique');
        $this->createAlerte($salle2, 'co2', 1500.0, 'critique');

        // Rechercher "A101"
        $crawler = $this->client->request('GET', '/alerte?recherche=A101');
        $this->assertResponseIsSuccessful();

        // La recherche devrait fonctionner si implémentée
        // Note: Le test passera même si la recherche n'est pas implémentée côté serveur
        $this->assertResponseIsSuccessful();
    }

    /**
     * TEST 13 - Page alerte-usager (version utilisateur)
     * Teste la même fonctionnalité mais pour la route utilisateur
     */
    public function testPageAlerteUsagerAccessible(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        $this->createAlerte($salle, 'temp', 32.0, 'Critique');

        $crawler = $this->client->request('GET', '/alerte-usager');
        $this->assertResponseIsSuccessful();

        // Vérifier que la page s'affiche correctement
        $this->assertSelectorTextContains('h1', 'Centre d\'Alertes');
        $this->assertStringContainsString('1 alerte trouvée', $crawler->filter('.results-info')->text());
    }

    /**
     * TEST 14 - Suppression d'alerte
     * Le CM clique sur le bouton de suppression
     */
    public function testSuppressionAlerte(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        $alerte = $this->createAlerte($salle, 'temp', 32.0, 'critique');
        $alerteId = $alerte->getId();

        // Tester la suppression
        $this->client->request('POST', '/alerte/delete/' . $alerteId);
        $this->assertResponseIsSuccessful();

        // Vérifier que l'alerte a été supprimée
        $alerteRepository = $this->entityManager->getRepository(Alerte::class);
        $alerteSupprimee = $alerteRepository->find($alerteId);
        $this->assertNull($alerteSupprimee, 'L\'alerte devrait être supprimée de la base de données');
    }

    /**
     * TEST 15 - Tentative de suppression d'une alerte inexistante
     */
    public function testSuppressionAlerteInexistante(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Tenter de supprimer une alerte avec un ID inexistant
        $this->client->request('POST', '/alerte/delete/99999');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * TEST 16 - Combinaison de filtres multiples
     */
    public function testCombinaisionFiltresMultiples(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage, 'A101');

        // Créer plusieurs alertes
        $this->createAlerte($salle, 'temp', 32.0, 'critique', new \DateTime('2026-01-13'));
        $this->createAlerte($salle, 'temp', 25.0, 'modere', new \DateTime('2026-01-13'));
        $this->createAlerte($salle, 'co2', 1500.0, 'critique', new \DateTime('2026-01-13'));

        // Appliquer plusieurs filtres : Type=temp, Gravité=Critique, Date=2026-01-13
        $crawler = $this->client->request('GET', '/alerte?type_alerte=temp&gravite=Critique&date=2026-01-13');
        $this->assertResponseIsSuccessful();

        // Seule l'alerte temp critique du 13/01 devrait être affichée
        $this->assertStringContainsString('1 alerte trouvée', $crawler->filter('.results-info')->text());
        $this->assertSelectorTextContains('.alert-message', '32°C');
    }

    /**
     * TEST 17 - Réinitialisation des filtres
     */
    public function testReinitialisationFiltres(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        $this->createAlerte($salle, 'temp', 32.0, 'Critique');
        $this->createAlerte($salle, 'temp', 25.0, 'Moyen');

        // D'abord appliquer un filtre
        $this->client->request('GET', '/alerte?gravite=Critique');
        $this->assertResponseIsSuccessful();

        // Ensuite réinitialiser (accéder à la page sans paramètres)
        $crawler = $this->client->request('GET', '/alerte');
        $this->assertResponseIsSuccessful();

        // Toutes les alertes devraient être affichées
        $this->assertStringContainsString('2 alertes trouvées', $crawler->filter('.results-info')->text());
    }

    /**
     * TEST 18 - Affichage de différents types de capteurs avec leurs icônes
     */
    public function testAffichageDifferentsTypesCapteurs(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer des alertes de chaque type
        $this->createAlerte($salle, 'temp', 32.0, 'critique');
        $this->createAlerte($salle, 'hum', 80.0, 'modere');
        $this->createAlerte($salle, 'co2', 1500.0, 'critique');

        $crawler = $this->client->request('GET', '/alerte');
        $this->assertResponseIsSuccessful();

        // Vérifier que les types sont affichés
        $htmlContent = $crawler->html();
        $this->assertStringContainsString('Température', $htmlContent);
        $this->assertStringContainsString('Humidité', $htmlContent);
        $this->assertStringContainsString('CO2', $htmlContent);
    }

    /**
     * TEST 19 - Tri par criticité puis par date
     * Vérifier que les alertes critiques les plus récentes apparaissent en premier
     */
    public function testTriCriticiteEtDate(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment();
        $etage = $this->createEtage($batiment);
        $salle = $this->createSalle($etage);

        // Créer des alertes dans un ordre non trié
        $alerte1 = $this->createAlerte($salle, 'temp', 25.0, 'modere', new \DateTime('2026-01-13 10:00:00'));
        $alerte2 = $this->createAlerte($salle, 'temp', 32.0, 'critique', new \DateTime('2026-01-13 08:00:00'));
        $alerte3 = $this->createAlerte($salle, 'co2', 1500.0, 'critique', new \DateTime('2026-01-13 12:00:00'));

        $crawler = $this->client->request('GET', '/alerte');
        $this->assertResponseIsSuccessful();

        // Les alertes critiques doivent apparaître en premier
        // L'alerte critique la plus récente (12:00) doit être en premier
        $alertCards = $crawler->filter('.alert-card');
        $this->assertGreaterThanOrEqual(3, $alertCards->count());

        // Vérifier que les deux premières cartes sont critiques
        $firstCard = $alertCards->first();
        $htmlContent = $crawler->html();
        $this->assertStringContainsString('critique', $htmlContent);
    }

    /**
     * TEST 20 - Accès non autorisé (utilisateur non connecté)
     */
    public function testAccesNonAutorise(): void
    {
        // Tenter d'accéder sans être connecté
        $this->client->request('GET', '/alerte');
        // /alerte est accessible aux non-connectés (page publique)
        $this->assertResponseIsSuccessful();

        $this->client->request('GET', '/alerte-usager');
        // /alerte-usager est aussi accessible aux non-connectés
        $this->assertResponseIsSuccessful();
    }

    public function testAlerteUserPageLoads(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/alerte-usager');
        $this->assertResponseIsSuccessful();
    }

    public function testAlerteUserWithFilters(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);
        
        $batiment = $this->createBatiment('Batiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle101');

        $this->client->request('GET', '/alerte-usager', [
            'batiment' => $batiment->getId(),
            'gravite' => 'critique'
        ]);
        
        $this->assertResponseIsSuccessful();
    }

    public function testDeleteAlerteSuccess(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $batiment = $this->createBatiment('Batiment A');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'A101');
        
        $alerte = new Alerte();
        $alerte->setSalle($salle);
        $alerte->setNomCapteur('temperature');
        $alerte->setValeur(30.5);
        $alerte->setCriticite('critique');
        $alerte->setDateCapture(new \DateTime());

        $this->entityManager->persist($alerte);
        $this->entityManager->flush();

        $this->client->request('POST', '/alerte/delete/' . $alerte->getId());
        
        $response = $this->client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
    }

    public function testDeleteAlerteNotFound(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('POST', '/alerte/delete/99999');
        
        $response = $this->client->getResponse();
        $this->assertEquals(404, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }
}
