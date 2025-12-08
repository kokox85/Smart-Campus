<?php

namespace App\Tests\Controller;

use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Entity\Donnees;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class HistoriqueControllerTest extends WebTestCase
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
        
        // 1. Supprimer les données
        $donnees = $this->entityManager->getRepository(Donnees::class)->findAll();
        foreach ($donnees as $donnee) {
            $this->entityManager->remove($donnee);
        }
        $this->entityManager->flush();

        // 2. Supprimer les salles
        $salles = $this->entityManager->getRepository(Salle::class)->findAll();
        foreach ($salles as $salle) {
            if ($salle->getSaId() !== null) {
                $salle->setSaId(null);
            }
            $this->entityManager->remove($salle);
        }
        $this->entityManager->flush();

        // 3. Supprimer les étages
        $etages = $this->entityManager->getRepository(Etage::class)->findAll();
        foreach ($etages as $etage) {
            $this->entityManager->remove($etage);
        }
        $this->entityManager->flush();

        // 4. Supprimer les bâtiments
        $batiments = $this->entityManager->getRepository(Batiment::class)->findAll();
        foreach ($batiments as $batiment) {
            $this->entityManager->remove($batiment);
        }
        $this->entityManager->flush();

        // 5. Supprimer les systèmes d'acquisition
        $systemes = $this->entityManager->getRepository(SystemeAcquisition::class)->findAll();
        foreach ($systemes as $systeme) {
            $this->entityManager->remove($systeme);
        }
        $this->entityManager->flush();
        
        $this->entityManager->clear();
    }

    /**
     * Méthode helper pour créer un bâtiment
     */
    private function createBatiment(string $nom = 'Bâtiment Test'): Batiment
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment($nom);
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Paris');
        $batiment->setCodePostal('75001');

        $this->entityManager->persist($batiment);
        $this->entityManager->flush();

        return $batiment;
    }

    /**
     * Méthode helper pour créer un étage
     */
    private function createEtage(Batiment $batiment, int $numeroEtage = 1): Etage
    {
        $etage = new Etage();
        $etage->setNumeroEtage($numeroEtage);
        $etage->setBatiment($batiment);

        $this->entityManager->persist($etage);
        $this->entityManager->flush();

        return $etage;
    }

    /**
     * Méthode helper pour créer une salle
     */
    private function createSalle(Etage $etage, string $nomSalle = 'Salle Test'): Salle
    {
        $salle = new Salle();
        $salle->setNomSalle($nomSalle);
        $salle->setEtageId($etage);
        $salle->setNbFenetres(2);
        $salle->setDateCreation(new \DateTime());

        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        return $salle;
    }

    /**
     * Méthode helper pour créer un système d'acquisition
     */
    private function createSa(string $statut = 'Actif'): SystemeAcquisition
    {
        $sa = new SystemeAcquisition();
        $sa->setStatut($statut);
        $sa->setDateCreation(new \DateTime());

        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        return $sa;
    }

    /**
     * Méthode helper pour créer des données de capteur
     */
    private function createDonnees(
        Salle $salle,
        SystemeAcquisition $sa,
        string $nom,
        string $valeur,
        \DateTime $dateCapture
    ): Donnees {
        $donnee = new Donnees();
        $donnee->setSalle($salle);
        $donnee->setSystemeAcquisition($sa);
        $donnee->setNom($nom);
        $donnee->setValeur($valeur);
        $donnee->setDateCapture($dateCapture);

        $this->entityManager->persist($donnee);
        $this->entityManager->flush();

        return $donnee;
    }

    /**
     * Test 1 : Accès à la page historique sans filtre
     */
    public function testPageHistoriqueSansFiltreAfficheTousLesBatiments(): void
    {
        // Créer des données de test
        $batiment1 = $this->createBatiment('Bâtiment A');
        $batiment2 = $this->createBatiment('Bâtiment B');

        // Requête GET vers la page historique
        $crawler = $this->client->request('GET', '/historique');

        // Vérifier le code de réponse
        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);

        // Vérifier que les bâtiments sont affichés
        $this->assertSelectorTextContains('h1', 'Historique');
        
        // Vérifier la présence du formulaire de sélection
        $this->assertSelectorExists('select[name="batiment"]');
        $this->assertSelectorExists('select[name="salle"]');
        $this->assertSelectorExists('input[name="date_debut"]');
        $this->assertSelectorExists('input[name="date_fin"]');
    }

    /**
     * Test 2 : Filtrer par bâtiment affiche les salles correspondantes
     */
    public function testFiltrerParBatimentAfficheSallesCorrespondantes(): void
    {
        // Créer des données de test
        $batiment1 = $this->createBatiment('Bâtiment A');
        $etage1 = $this->createEtage($batiment1, 1);
        $salle1 = $this->createSalle($etage1, 'Salle A101');
        $salle2 = $this->createSalle($etage1, 'Salle A102');

        $batiment2 = $this->createBatiment('Bâtiment B');
        $etage2 = $this->createEtage($batiment2, 1);
        $salle3 = $this->createSalle($etage2, 'Salle B101');

        // Requête avec filtre bâtiment
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment1->getId()
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier que le bâtiment sélectionné est bien passé au template
        // (on vérifie via la réponse HTML)
        $this->assertStringContainsString('Salle A101', $this->client->getResponse()->getContent());
        $this->assertStringContainsString('Salle A102', $this->client->getResponse()->getContent());
    }

    /**
     * Test 3 : Affichage des graphiques avec des données
     */
    public function testAffichageGraphiquesAvecDonnees(): void
    {
        // Créer la structure complète
        $batiment = $this->createBatiment('Bâtiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSa('Actif');

        // Lier le SA à la salle
        $salle->setSaId($sa);
        $this->entityManager->flush();

        // Créer des données pour les 3 types de capteurs
        $dateDebut = new \DateTime('2025-12-08 10:00:00');
        $dateFin = new \DateTime('2025-12-08 12:00:00');
        
        // Température
        $this->createDonnees($salle, $sa, 'temperature', '20.5', new \DateTime('2025-12-08 10:30:00'));
        $this->createDonnees($salle, $sa, 'temperature', '21.0', new \DateTime('2025-12-08 11:00:00'));
        
        // CO2
        $this->createDonnees($salle, $sa, 'co2', '800', new \DateTime('2025-12-08 10:30:00'));
        $this->createDonnees($salle, $sa, 'co2', '950', new \DateTime('2025-12-08 11:00:00'));
        
        // Humidité
        $this->createDonnees($salle, $sa, 'humidite', '45', new \DateTime('2025-12-08 10:30:00'));
        $this->createDonnees($salle, $sa, 'humidite', '48', new \DateTime('2025-12-08 11:00:00'));

        // Requête avec filtres complets
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2025-12-08T10:00',
            'date_fin' => '2025-12-08T12:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier que les graphiques sont présents dans le HTML
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Évolution de la température', $content);
        $this->assertStringContainsString('Niveau de CO2', $content);
        $this->assertStringContainsString('Taux d\'humidité', $content);
    }

    /**
     * Test 4 : Aucune donnée trouvée affiche un message
     */
    public function testAucuneDonneeTrouveeAfficheMessage(): void
    {
        // Créer la structure sans données
        $batiment = $this->createBatiment('Bâtiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSa('Actif');

        $salle->setSaId($sa);
        $this->entityManager->flush();

        // Requête avec une période sans données
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2025-12-01T10:00',
            'date_fin' => '2025-12-01T12:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier le message flash
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Aucune donnée trouvée', $content);
    }

    /**
     * Test 5 : Salle inexistante renvoie la page sans erreur
     */
    public function testSalleInexistanteRenvoiePageSansErreur(): void
    {
        // Créer seulement un bâtiment
        $batiment = $this->createBatiment('Bâtiment Test');

        // Requête avec un ID de salle qui n'existe pas
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => 99999,
            'date_debut' => '2025-12-08T10:00',
            'date_fin' => '2025-12-08T12:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier qu'aucun graphique n'est affiché
        $content = $this->client->getResponse()->getContent();
        $this->assertStringNotContainsString('Évolution de la température', $content);
    }

    /**
     * Test 6 : Vérifier les seuils de température selon la saison
     */
    public function testSeuilsTemperatureSelonSaison(): void
    {
        // Créer la structure complète
        $batiment = $this->createBatiment('Bâtiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSa('Actif');

        $salle->setSaId($sa);
        $this->entityManager->flush();

        // Créer des données de température
        $this->createDonnees($salle, $sa, 'temperature', '20.5', new \DateTime('2025-12-08 10:30:00'));

        // Requête
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2025-12-08T10:00',
            'date_fin' => '2025-12-08T12:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier que les seuils d'hiver sont affichés (décembre = hiver)
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Objectif (19', $content); // Objectif hiver
        $this->assertStringContainsString('Seuil min (17', $content); // Min hiver
        $this->assertStringContainsString('Seuil max (21', $content); // Max hiver
    }

    /**
     * Test 7 : Vérifier les seuils de CO2
     */
    public function testSeuilsCO2(): void
    {
        // Créer la structure complète
        $batiment = $this->createBatiment('Bâtiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSa('Actif');

        $salle->setSaId($sa);
        $this->entityManager->flush();

        // Créer des données de CO2
        $this->createDonnees($salle, $sa, 'co2', '1200', new \DateTime('2025-12-08 10:30:00'));

        // Requête
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2025-12-08T10:00',
            'date_fin' => '2025-12-08T12:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier les seuils de CO2
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Zone verte max (1000 ppm)', $content);
        $this->assertStringContainsString('Zone jaune max (1500 ppm)', $content);
        $this->assertStringContainsString('Zone rouge', $content);
    }

    /**
     * Test 8 : Vérifier le seuil d'humidité
     */
    public function testSeuilHumidite(): void
    {
        // Créer la structure complète
        $batiment = $this->createBatiment('Bâtiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSa('Actif');

        $salle->setSaId($sa);
        $this->entityManager->flush();

        // Créer des données d'humidité
        $this->createDonnees($salle, $sa, 'humidite', '55', new \DateTime('2025-12-08 10:30:00'));

        // Requête
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2025-12-08T10:00',
            'date_fin' => '2025-12-08T12:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier le seuil critique d'humidité
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Seuil critique (70%)', $content);
    }

    /**
     * Test 9 : Plusieurs données sur la même période
     */
    public function testPlusieursDonneesSurMemePeriode(): void
    {
        // Créer la structure complète
        $batiment = $this->createBatiment('Bâtiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSa('Actif');

        $salle->setSaId($sa);
        $this->entityManager->flush();

        // Créer plusieurs données de température
        for ($i = 0; $i < 10; $i++) {
            $date = new \DateTime('2025-12-08 10:00:00');
            $date->modify("+{$i} minutes");
            $temperature = 20 + ($i * 0.1);
            $this->createDonnees($salle, $sa, 'temperature', (string)$temperature, $date);
        }

        // Requête
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2025-12-08T09:00',
            'date_fin' => '2025-12-08T11:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier que le graphique de température est bien affiché
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Évolution de la température', $content);
        $this->assertStringContainsString('Salle 101', $content);
    }

    /**
     * Test 10 : Données mixtes (température, CO2 et humidité ensemble)
     */
    public function testDonneesMixtes(): void
    {
        // Créer la structure complète
        $batiment = $this->createBatiment('Bâtiment Test');
        $etage = $this->createEtage($batiment, 1);
        $salle = $this->createSalle($etage, 'Salle 101');
        $sa = $this->createSa('Actif');

        $salle->setSaId($sa);
        $this->entityManager->flush();

        // Créer des données mixtes au même moment
        $date = new \DateTime('2025-12-08 10:30:00');
        $this->createDonnees($salle, $sa, 'temperature', '21.5', $date);
        $this->createDonnees($salle, $sa, 'co2', '850', $date);
        $this->createDonnees($salle, $sa, 'humidite', '50', $date);

        // Requête
        $crawler = $this->client->request('GET', '/historique', [
            'batiment' => $batiment->getId(),
            'salle' => $salle->getId(),
            'date_debut' => '2025-12-08T10:00',
            'date_fin' => '2025-12-08T11:00'
        ]);

        $this->assertResponseIsSuccessful();
        
        // Vérifier que les 3 graphiques sont présents
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString('🌡️', $content); // Emoji température
        $this->assertStringContainsString('🌫️', $content); // Emoji CO2
        $this->assertStringContainsString('💧', $content); // Emoji humidité
    }
}
