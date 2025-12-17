<?php

namespace App\Tests\Controller\SalleController;

use App\Entity\Salle;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GestionSalleControllerTest extends WebTestCase
{
    public function testPageGestionEstAccessible(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/gestion-salle');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Gestion des salles');
    }


}
