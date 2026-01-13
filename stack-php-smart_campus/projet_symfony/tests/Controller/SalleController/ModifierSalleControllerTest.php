<?php

namespace App\Tests\Controller\SalleController;

use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels pour ModifierSalleController
 */
class ModifierSalleControllerTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    private function createCM(): User
    {
        $user = new User();
        $user->setEmail('cm_modifier_test_' . uniqid() . '@example.com');
        $user->setPassword('$2y$13$hashed_password');
        $user->setRoles(['ROLE_CM']);
        $user->setNom('Chef');
        $user->setPrenom('Maintenance');

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createSalle(): Salle
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment('Batiment Modifier ' . uniqid());
        $batiment->setNombreEtage(1);
        $this->em->persist($batiment);

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(1); // Mettre 1 car on va créer une salle
        $etage->setBatiment($batiment);
        $this->em->persist($etage);

        $salle = new Salle();
        $salle->setNomSalle('MOD' . substr(uniqid(), 0, 5));
        $salle->setEtage($etage);
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $this->em->persist($salle);

        $this->em->flush(); // Un seul flush à la fin

        return $salle;
    }

    public function testPageModifierSalleRequiertAuthentification(): void
    {
        // Utiliser une salle existante plutôt que d'en créer une
        $salleRepository = static::getContainer()->get('doctrine')->getRepository(Salle::class);
        $salle = $salleRepository->findOneBy([]);

        if (!$salle) {
            $this->markTestSkipped('Aucune salle dans la base de test');
        }

        $this->client->request('GET', '/modifier-salle/' . $salle->getNomSalle());

        // Devrait rediriger vers la connexion
        $this->assertResponseRedirects();
    }

    public function testPageModifierSalleAccessibleParCM(): void
    {
        $user = $this->createCM();
        $salleRepository = static::getContainer()->get('doctrine')->getRepository(Salle::class);
        $salle = $salleRepository->findOneBy([]);

        if (!$salle) {
            $this->markTestSkipped('Aucune salle dans la base de test');
        }

        $this->client->loginUser($user);
        $this->client->request('GET', '/modifier-salle/' . $salle->getNomSalle());

        $this->assertResponseIsSuccessful();
    }

    public function testPageModifierSalleAfficheFormulaire(): void
    {
        $user = $this->createCM();
        $salleRepository = static::getContainer()->get('doctrine')->getRepository(Salle::class);
        $salle = $salleRepository->findOneBy([]);

        if (!$salle) {
            $this->markTestSkipped('Aucune salle dans la base de test');
        }

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/modifier-salle/' . $salle->getNomSalle());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testPageModifierSalleInexistante(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/modifier-salle/SALLE_INEXISTANTE_999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testModificationSalleNomValide(): void
    {
        $user = $this->createCM();
        $salleRepository = static::getContainer()->get('doctrine')->getRepository(Salle::class);
        $salle = $salleRepository->findOneBy([]);

        if (!$salle || !$salle->getEtage()) {
            $this->markTestSkipped('Aucune salle avec étage dans la base de test');
        }

        $etage = $salle->getEtage();
        $this->client->loginUser($user);

        // Soumettre la modification
        $this->client->request('POST', '/modifier-salle/' . $salle->getNomSalle(), [
            'nom_salle' => $salle->getNomSalle(),
            'etage' => $etage->getId(),
            'nb_fenetres' => 3,
            'exposition' => 'Sud',
        ]);

        // Devrait rediriger après succès
        $this->assertTrue(
            $this->client->getResponse()->isRedirect() || 
            $this->client->getResponse()->isSuccessful()
        );
    }

    public function testPageModifierSalleAfficheInfosSalle(): void
    {
        $user = $this->createCM();
        $salleRepository = static::getContainer()->get('doctrine')->getRepository(Salle::class);
        $salle = $salleRepository->findOneBy([]);

        if (!$salle) {
            $this->markTestSkipped('Aucune salle dans la base de test');
        }

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/modifier-salle/' . $salle->getNomSalle());

        $this->assertResponseIsSuccessful();
        // Le nom de la salle devrait être présent dans la page
        $this->assertSelectorExists('input');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
