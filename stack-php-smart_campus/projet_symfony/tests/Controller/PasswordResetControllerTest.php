<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class PasswordResetControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();

        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        $connection->executeStatement('TRUNCATE TABLE `user`');
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if ($this->entityManager) {
            $this->entityManager->close();
            $this->entityManager = null;
        }
    }

    private function createUser(string $email): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail($email)
            ->setNom('NomTest')
            ->setPrenom('PrenomTest')
            ->setRoles(['ROLE_CM'])
            ->setPassword($hasher->hashPassword($user, 'ancienMdp123'));

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    /**
     * TEST 1 : Demande de réinitialisation
     */
    public function testPasswordResetRequestProcess(): void
    {
        $emailAddress = 'chargerdemission@yahoo.com';
        $this->createUser($emailAddress);

        $crawler = $this->client->request('GET', '/mot-de-passe-oublie');
        $form = $crawler->filter('form button[type="submit"]')->form();
        $this->client->submit($form, ['email' => $emailAddress]);

        $this->assertResponseRedirects('/mot-de-passe-oublie');

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $emailAddress]);
        $this->assertNotNull($user->getResetToken());
    }

    /**
     * TEST 2 : Lien expiré
     */
    public function testExpiredToken(): void
    {
        $user = $this->createUser('expired@test.com');
        $user->setResetToken('token_expire');
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('-2 hours'));
        $this->entityManager->flush();

        $this->client->request('GET', '/reinitialiser-mot-de-passe/token_expire');
        $this->assertResponseRedirects('/mot-de-passe-oublie');
    }

    /**
     * TEST 3 : Complexité du mot de passe
     */
    public function testPasswordComplexity(): void
    {
        $user = $this->createUser('short@test.com');
        $token = 'token_short';
        $user->setResetToken($token);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/reinitialiser-mot-de-passe/' . $token);
        $form = $crawler->filter('form button[type="submit"]')->form([
            'new_password' => '123',
            'confirm_password' => '123'
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/reinitialiser-mot-de-passe/' . $token);
    }

    /**
     * TEST 4 : Succès complet
     */
    public function testSuccessfulPasswordReset(): void
    {
        $email = 'success@test.com';
        $user = $this->createUser($email);
        $oldHash = $user->getPassword();

        $token = 'token_valide_123';
        $user->setResetToken($token);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/reinitialiser-mot-de-passe/' . $token);
        $form = $crawler->filter('form button[type="submit"]')->form([
            'new_password' => 'NouveauMdp123!',
            'confirm_password' => 'NouveauMdp123!'
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/connexion');

        // ON RÉCUPÈRE L'UTILISATEUR DEPUIS LA DB À NOUVEAU
        // Cela évite l'erreur "Entity not managed"
        $userUpdated = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        $this->assertNotEquals($oldHash, $userUpdated->getPassword(), "Le mot de passe n'a pas été modifié en base.");
        $this->assertNull($userUpdated->getResetToken(), "Le token n'a pas été nettoyé.");
    }
}