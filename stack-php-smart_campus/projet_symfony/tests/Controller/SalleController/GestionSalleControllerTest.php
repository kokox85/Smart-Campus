<?php

namespace App\Tests\Controller\SalleController;

use App\Entity\User;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class GestionSalleControllerTest extends WebTestCase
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
     * Test : Accès à la page gestion salle sans authentification
     */
    public function testAccesGestionSalleSansAuthentification(): void
    {
        $this->client->request('GET', '/gestion-salle');
        $this->assertResponseRedirects('/connexion');
    }

    /**
     * Test : Accès refusé pour un technicien
     */
    public function testAccesRefuseTechnicien(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/gestion-salle');
        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * Test : Accès autorisé pour un CM
     */
    public function testAccesAutoriseCM(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/gestion-salle');
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Affichage de la liste des salles
     */
    public function testAffichageListeSalles(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer quelques salles
        $etage = $this->createEtage();

        $salle1 = new Salle();
        $salle1->setNomSalle('A101');
        $salle1->setNombreFenetre(3);
        $salle1->setExposition('Sud');
        $salle1->setEtage($etage);
        $this->entityManager->persist($salle1);

        $salle2 = new Salle();
        $salle2->setNomSalle('A102');
        $salle2->setNombreFenetre(2);
        $salle2->setExposition('Nord');
        $salle2->setEtage($etage);
        $this->entityManager->persist($salle2);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/gestion-salle');

        // Vérifier que les salles sont affichées
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'A101');
        $this->assertSelectorTextContains('body', 'A102');
    }

    /**
     * Test : Ajout d'une nouvelle salle avec succès
     */
    public function testAjoutSalleAvecSucces(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $etage = $this->createEtage();

        // Soumettre le formulaire d'ajout
        $this->client->request('POST', '/gestion-salle', [
            'nom_salle' => 'B201',
            'etage_id' => $etage->getId(),
            'nb_fenetres' => 4,
            'exposition' => 'Est'
        ]);

        $this->assertResponseRedirects('/gestion-salle');

        // Vérifier que la salle a été créée
        $salle = $this->entityManager->getRepository(Salle::class)->findOneBy(['nomSalle' => 'B201']);
        $this->assertNotNull($salle);
        $this->assertEquals('B201', $salle->getNomSalle());
        $this->assertEquals(4, $salle->getNombreFenetre());
        $this->assertEquals('Est', $salle->getExposition());
    }

    /**
     * Test : Échec d'ajout avec champs manquants
     */
    public function testAjoutSalleEchecChampManquant(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $etage = $this->createEtage();

        // Soumettre le formulaire sans nom de salle
        $this->client->request('POST', '/gestion-salle', [
            'etage_id' => $etage->getId(),
            'nb_fenetres' => 4,
            'exposition' => 'Est'
        ]);

        $this->assertResponseRedirects('/gestion-salle');

        // Suivre la redirection pour vérifier le message flash
        $crawler = $this->client->followRedirect();

        // Vérifier qu'un message d'erreur est présent dans la page
        $html = $crawler->html();
        $this->assertTrue(
            str_contains($html, 'alert') ||
            str_contains($html, 'error') ||
            str_contains($html, 'requis'),
            'Un message d\'erreur devrait être affiché'
        );
    }

    /**
     * Test : Échec d'ajout avec étage invalide
     */
    public function testAjoutSalleEchecEtageInvalide(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Soumettre le formulaire avec un ID d'étage inexistant
        $this->client->request('POST', '/gestion-salle', [
            'nom_salle' => 'C301',
            'etage_id' => 99999,
            'nb_fenetres' => 2,
            'exposition' => 'Ouest'
        ]);

        $this->assertResponseRedirects('/gestion-salle');

        // Vérifier qu'aucune salle n'a été créée
        $salle = $this->entityManager->getRepository(Salle::class)->findOneBy(['nomSalle' => 'C301']);
        $this->assertNull($salle);
    }

    /**
     * Test : Échec d'ajout d'une salle avec un nom déjà existant
     */
    public function testAjoutSalleEchecNomDuplique(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $etage = $this->createEtage();

        // Créer une première salle
        $salle1 = new Salle();
        $salle1->setNomSalle('D401');
        $salle1->setNombreFenetre(2);
        $salle1->setExposition('Nord');
        $salle1->setEtage($etage);
        $this->entityManager->persist($salle1);
        $this->entityManager->flush();

        // Tenter d'ajouter une salle avec le même nom
        $this->client->request('POST', '/gestion-salle', [
            'nom_salle' => 'D401',
            'etage_id' => $etage->getId(),
            'nb_fenetres' => 3,
            'exposition' => 'Sud'
        ]);

        $this->assertResponseRedirects('/gestion-salle');

        // Vérifier qu'il n'y a toujours qu'une seule salle avec ce nom
        $salles = $this->entityManager->getRepository(Salle::class)->findBy(['nomSalle' => 'D401']);
        $this->assertCount(1, $salles);
    }

    /**
     * Test : Vérifier l'affichage des bâtiments dans le formulaire
     */
    public function testAffichageBatimentsFormulaire(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        // Créer plusieurs bâtiments
        $batiment1 = new Batiment();
        $batiment1->setNomBatiment('Bâtiment A');
        $batiment1->setNombreEtage(3);
        $batiment1->setNombreSalle(10);
        $batiment1->setAdresse('1 Rue A');
        $batiment1->setVille('Ville A');
        $batiment1->setCodePostal('11111');
        $this->entityManager->persist($batiment1);

        $batiment2 = new Batiment();
        $batiment2->setNomBatiment('Bâtiment B');
        $batiment2->setNombreEtage(2);
        $batiment2->setNombreSalle(8);
        $batiment2->setAdresse('2 Rue B');
        $batiment2->setVille('Ville B');
        $batiment2->setCodePostal('22222');
        $this->entityManager->persist($batiment2);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/gestion-salle');

        // Vérifier que les bâtiments sont affichés dans le formulaire
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Bâtiment A');
        $this->assertSelectorTextContains('body', 'Bâtiment B');
    }

}
