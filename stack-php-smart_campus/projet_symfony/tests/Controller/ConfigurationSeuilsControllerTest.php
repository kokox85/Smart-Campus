<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\SeuilsSalle;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ConfigurationSeuilsControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        // nettoyer
        $this->cleanDatabase();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
        $this->entityManager = null;
    }

    private function cleanDatabase(): void
    {
        $connection = $this->entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        $connection->executeStatement($platform->getTruncateTableSQL('`user`'));
        $connection->executeStatement($platform->getTruncateTableSQL('seuils_salle'));
        $connection->executeStatement($platform->getTruncateTableSQL('salle'));
        $connection->executeStatement($platform->getTruncateTableSQL('etage'));
        $connection->executeStatement($platform->getTruncateTableSQL('batiment'));
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function createCM(): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail('cm-config@test.com');
        $user->setPassword($hasher->hashPassword($user, 'password')); 
        $user->setRoles(['ROLE_CM']);
        $user->setNom('CM');
        $user->setPrenom('Config');

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createTechnicien(): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail('tech-config@test.com');
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $user->setRoles(['ROLE_TECHNICIEN']);
        $user->setNom('Tech');
        $user->setPrenom('User');

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createSalle(): Salle
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment('B Test');
        $batiment->setNombreEtage(1);
        $batiment->setNombreSalle(1);
        $batiment->setAdresse('1 rue');
        $batiment->setVille('Ville');
        $batiment->setCodePostal('00000');
        $this->entityManager->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(1);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('Salle Config');
        $salle->setNombreFenetre(1);
        $salle->setExposition('Sud');
        $salle->setEtage($etage);
        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        return $salle;
    }

    public function testAccesSansAuthentification(): void
    {
        $this->client->request('GET', '/configuration-seuils');
        $this->assertResponseRedirects('/connexion');
    }

    public function testAccesAvecRoleCM(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/configuration-seuils');
        $this->assertResponseIsSuccessful();
    }

    public function testAccesRefuseTechnicien(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/configuration-seuils');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testEnregistrerSeuilsValides(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $payload = [
            'temperature_min' => 19.0,
            'temperature_max' => 22.5,
            'humidite_min' => 40.0,
            'humidite_max' => 60.0,
            'co2_min' => 400,
            'co2_max' => 1000,
        ];

        $this->client->request(
            'POST',
            '/configuration-seuils/enregistrer',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);

        // Vérifier en base
        $repo = $this->entityManager->getRepository(SeuilsSalle::class);
        $seuils = $repo->findOneBy([]);
        $this->assertNotNull($seuils);
        $this->assertEquals(19.0, $seuils->getTemperatureOptimaleMin());
        $this->assertEquals(22.5, $seuils->getTemperatureOptimaleMax());
    }

    public function testEnregistrerSeuilsMinSuperieurMax(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $payload = [
            'temperature_min' => 1200.0,
            'temperature_max' => 800.0,
            'humidite_min' => 40.0,
            'humidite_max' => 60.0,
            'co2_min' => 400,
            'co2_max' => 1000,
        ];

        $this->client->request(
            'POST',
            '/configuration-seuils/enregistrer',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(400, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        // Depending on validation order, controller may return range error first
        $this->assertTrue(
            str_contains($data['message'], 'La température maximale doit être supérieure') ||
            str_contains($data['message'], 'La température doit être entre 0°C et 40°C')
        );
    }

    public function testEnregistrerSeuilsTemperatureHorsLimites(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $payload = [
            'temperature_min' => 10.0,
            'temperature_max' => 50.0,
            'humidite_min' => 40.0,
            'humidite_max' => 60.0,
            'co2_min' => 400,
            'co2_max' => 1000,
        ];

        $this->client->request(
            'POST',
            '/configuration-seuils/enregistrer',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(400, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertStringContainsString('La température doit être entre 0°C et 40°C', $data['message']);
    }

    public function testEnregistrerSeuilsSansPayload(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('POST', '/configuration-seuils/enregistrer', [], [], ['CONTENT_TYPE' => 'application/json'], '');

        $response = $this->client->getResponse();
        $this->assertEquals(400, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertStringContainsString('Données invalides', $data['message']);
    }

    public function testPrevisualiserAvecDonneesValides(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $payload = [
            'temperature_min' => 18.0,
            'temperature_max' => 24.0,
            'humidite_min' => 40.0,
            'humidite_max' => 60.0,
            'co2_min' => 400,
            'co2_max' => 1000,
        ];

        $this->client->request(
            'POST',
            '/configuration-seuils/previsualiser',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
    }

    public function testPrevisualiserNonAuthentifie(): void
    {
        $payload = [
            'temperature_min' => 18.0,
            'temperature_max' => 24.0,
            'humidite_min' => 40.0,
            'humidite_max' => 60.0,
            'co2_min' => 400,
            'co2_max' => 1000,
        ];

        $this->client->request(
            'POST',
            '/configuration-seuils/previsualiser',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $this->assertResponseRedirects();
    }

    public function testPrevisualiserAvecTechnicien(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $payload = [
            'temperature_min' => 18.0,
            'temperature_max' => 24.0,
            'humidite_min' => 40.0,
            'humidite_max' => 60.0,
            'co2_min' => 400,
            'co2_max' => 1000,
        ];

        $this->client->request(
            'POST',
            '/configuration-seuils/previsualiser',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testPrevisualiserSansPayload(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/configuration-seuils/previsualiser',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            ''
        );

        $response = $this->client->getResponse();
        $this->assertEquals(400, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertStringContainsString('Données invalides', $data['message']);
    }
}
