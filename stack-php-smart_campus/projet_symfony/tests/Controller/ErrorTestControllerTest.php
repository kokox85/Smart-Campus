<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels pour ErrorTestController
 */
class ErrorTestControllerTest extends WebTestCase
{
    public function test404ErrorPage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/test-error/404');

        $this->assertResponseStatusCodeSame(404);
    }

    public function test403ErrorPage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/test-error/403');

        $this->assertResponseStatusCodeSame(403);
    }

    public function test500ErrorPage(): void
    {
        $client = static::createClient();
        $client->catchExceptions(false);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Erreur de test pour la page 500');

        $client->request('GET', '/test-error/500');
    }

    public function test403RoleErrorPage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/test-error/403-role');

        $this->assertResponseStatusCodeSame(302);
    }
}
