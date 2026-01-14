<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Service\Documentation\DocumentationService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Tests fonctionnels pour DocumentationSAController
 */
class DocumentationSAControllerTest extends WebTestCase
{
    public function testIndexDisplaysDocumentation(): void
    {
        $client = static::createClient();
        
        // Créer un utilisateur pour authentification
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        
        $user = new User();
        $user->setEmail('doc@test.com');
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $user->setRoles(['ROLE_TECHNICIEN']);
        $user->setNom('Test');
        $user->setPrenom('User');
        
        $entityManager->persist($user);
        $entityManager->flush();
        
        $client->loginUser($user);
        $client->request('GET', '/documentation-sa');

        $this->assertResponseIsSuccessful();
        
        $entityManager->remove($user);
        $entityManager->flush();
    }
}
