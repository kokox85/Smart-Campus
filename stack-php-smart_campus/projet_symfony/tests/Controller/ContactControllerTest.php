<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels pour ContactController
 */
class ContactControllerTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    private function createUser(string $role = 'ROLE_USER'): User
    {
        $user = new User();
        $user->setEmail('contact_test_' . uniqid() . '@example.com');
        $user->setPassword('$2y$13$hashed_password');
        $user->setRoles([$role]);
        $user->setNom('Test');
        $user->setPrenom('User');

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function testPageContactAccessibleSansAuthentification(): void
    {
        $this->client->request('GET', '/contact');

        $this->assertResponseIsSuccessful();
    }

    public function testPageContactRenduCorrect(): void
    {
        $crawler = $this->client->request('GET', '/contact');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('body');
    }

    public function testPageContactAccessibleAvecUtilisateur(): void
    {
        $user = $this->createUser('ROLE_USER');
        $this->client->loginUser($user);

        $this->client->request('GET', '/contact');

        $this->assertResponseIsSuccessful();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
