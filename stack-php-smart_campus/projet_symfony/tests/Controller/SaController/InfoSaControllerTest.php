<?php

namespace App\Tests\Controller\SaController;

use App\Entity\User;
use App\Entity\SystemeAcquisition;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class InfoSaControllerTest extends WebTestCase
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
     * Test : SA inexistant renvoie 404
     */
    public function testSaInexistantRenvoie404(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/info-sa/99999');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Test : Affichage page info SA avec succès
     */
    public function testAffichagePageInfoSaAvecSucces(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer un SA
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $this->client->request('GET', '/info-sa/' . $sa->getId());
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Affichage SA avec état stock-disponible
     */
    public function testAffichageSaStockDisponible(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/info-sa/' . $sa->getId());
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        // Le template affiche "Stock (Disponible)" au lieu de l'état brut
        $this->assertStringContainsString('Stock (Disponible)', $html);
    }

    /**
     * Test : Affichage SA avec état installé-opérationnel
     */
    public function testAffichageSaInstalleOperationnel(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/info-sa/' . $sa->getId());
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        // Le template affiche "Installé (Opérationnel)" au lieu de l'état brut
        $this->assertStringContainsString('Installé (Opérationnel)', $html);
    }

    /**
     * Test : GET ne change pas l'état
     */
    public function testGetNeChangePasEtat(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();
        $etatInitial = $sa->getEtat();

        // Faire une requête GET
        $this->client->request('GET', '/info-sa/' . $saId);

        $this->assertResponseIsSuccessful();

        // Vérifier que l'état n'a pas changé
        $this->entityManager->clear();
        $saInchange = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals($etatInitial, $saInchange->getEtat());
    }

    /**
     * Test : Affichage de la date de création
     */
    public function testAffichageDateCreation(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $dateCreation = new \DateTime('2024-01-15');
        $sa = new SystemeAcquisition();
        $sa->setDateCreation($dateCreation);
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/info-sa/' . $sa->getId());
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('2024', $html);
    }

    /**
     * Test : Affichage SA avec salle associée
     */
    public function testAffichageSaAvecSalleAssociee(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer une salle
        $batiment = new Batiment();
        $batiment->setNomBatiment('Batiment Test');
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

        // Créer un SA associé à la salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/info-sa/' . $sa->getId());
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('A101', $html);
    }
}
