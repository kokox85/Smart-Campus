<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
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
        // Désactiver les contraintes pour éviter les erreurs de clés étrangères
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        $connection->executeStatement($platform->getTruncateTableSQL('`user`'));
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function createUser(string $email, array $roles): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail($email)
            ->setNom('NomTest')
            ->setPrenom('PrenomTest')
            ->setRoles($roles);

        // Validation du hachage (Condition 3)
        $password = 'password123';
        $user->setPassword($hasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function testLoginSuccessForCM(): void
    {
        $this->createUser('cm@test.com', ['ROLE_CM']);
        $crawler = $this->client->request('GET', '/connexion');

        $form = $crawler->filter('button[type="submit"]')->form([
            '_username' => 'cm@test.com',
            '_password' => 'password123',
        ]);

        $this->client->submit($form);

        // Selon ton code, la première redirection après login va vers /accueil (hub)
        $this->assertResponseRedirects('/accueil');
        $this->client->followRedirect();

        // Puis le AccueilController redirige vers /accueil-cm
        $this->assertResponseRedirects('/accueil-cm');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
    }

    public function testLoginSuccessForTechnicien(): void
    {
        $this->createUser('tech@test.com', ['ROLE_TECHNICIEN']);
        $crawler = $this->client->request('GET', '/connexion');

        $form = $crawler->filter('button[type="submit"]')->form([
            '_username' => 'tech@test.com',
            '_password' => 'password123',
        ]);

        $this->client->submit($form);

        // On suit la chaîne de redirection : Login -> Accueil -> Accueil Technicien
        $this->client->followRedirect(); // Vers /accueil
        $this->assertResponseRedirects('/accueil-technicien');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
    }

    public function testDashboardAccessRequiresAuthentication(): void
    {
        // Condition 1 : L'accès nécessite une authentification
        $this->client->request('GET', '/accueil-cm');
        $this->assertResponseRedirects('/connexion');
    }

    public function testLoginFailure(): void
    {
        $this->createUser('user@test.com', ['ROLE_USER']);
        $crawler = $this->client->request('GET', '/connexion');

        $form = $crawler->filter('button[type="submit"]')->form([
            '_username' => 'user@test.com',
            '_password' => 'mauvais-password',
        ]);

        $this->client->submit($form);
        $this->assertResponseRedirects('/connexion');

        $this->client->followRedirect();
        // Vérifie qu'on reste bien sur la page avec une erreur
        $this->assertSelectorExists('.alert-danger');
    }

    public function testForbiddenAccessBetweenRoles(): void
    {
        $user = $this->createUser('cm_wrong@test.com', ['ROLE_CM']);
        $this->client->loginUser($user);

        // Un CM ne doit pas pouvoir accéder au dashboard technicien directement
        $this->client->request('GET', '/accueil-technicien');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testLogout(): void
    {
        $user = $this->createUser('logout@test.com', ['ROLE_USER']);
        $this->client->loginUser($user);

        $this->client->request('GET', '/deconnexion');
        $this->assertResponseRedirects('/connexion'); // Dépend de ton security.yaml
    }
}