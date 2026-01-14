<?php

namespace App\Tests\Controller;

use App\Service\ResetDefaultPassword\ResetDefaultPasswordService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels pour ResetDefaultPasswordController
 */
class ResetDefaultPasswordControllerTest extends WebTestCase
{
    public function testResetDefaultPasswordsDisplaysResetAccounts(): void
    {
        $client = static::createClient();
        
        $resetService = $this->createMock(ResetDefaultPasswordService::class);
        $resetService->method('resetDefaultPasswords')
            ->willReturn([
                'resetAccounts' => [
                    [
                        'role' => 'Administrateur',
                        'email' => 'admin@test.com',
                        'password' => 'newpass123',
                    ],
                    [
                        'role' => 'Technicien',
                        'email' => 'tech@test.com',
                        'password' => 'techpass456',
                    ],
                ],
            ]);

        static::getContainer()->set(ResetDefaultPasswordService::class, $resetService);

        $client->request('GET', '/admin/reset-default-passwords');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Mots de passe réinitialisés', $client->getResponse()->getContent());
        $this->assertStringContainsString('admin@test.com', $client->getResponse()->getContent());
        $this->assertStringContainsString('tech@test.com', $client->getResponse()->getContent());
        $this->assertStringContainsString('newpass123', $client->getResponse()->getContent());
    }

    public function testResetDefaultPasswordsHandlesEmptyAccounts(): void
    {
        $client = static::createClient();
        
        $resetService = $this->createMock(ResetDefaultPasswordService::class);
        $resetService->method('resetDefaultPasswords')
            ->willReturn([
                'resetAccounts' => [],
            ]);

        static::getContainer()->set(ResetDefaultPasswordService::class, $resetService);

        $client->request('GET', '/admin/reset-default-passwords');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Mots de passe réinitialisés', $client->getResponse()->getContent());
    }
}
