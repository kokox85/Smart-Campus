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
        $this->assertStringContainsString('stock-disponible', $html);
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
        $this->assertStringContainsString('installé-opérationnel', $html);
    }

    /**
     * Test : Changement d'état vers stock-disponible
     */
    public function testChangementEtatVersStockDisponible(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-hs');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();

        // Changer l'état
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'stock-disponible'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals('stock-disponible', $saModifie->getEtat());
    }

    /**
     * Test : Changement d'état vers installé-opérationnel
     */
    public function testChangementEtatVersInstalleOperationnel(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-installer');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();

        // Changer l'état
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'installé-opérationnel'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals('installé-opérationnel', $saModifie->getEtat());
    }

    /**
     * Test : Changement d'état vers installé-hs
     */
    public function testChangementEtatVersInstalleHs(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();

        // Changer l'état
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'installé-hs'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals('installé-hs', $saModifie->getEtat());
    }

    /**
     * Test : Changement d'état vers stock-hs
     */
    public function testChangementEtatVersStockHs(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();

        // Changer l'état
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'stock-hs'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals('stock-hs', $saModifie->getEtat());
    }

    /**
     * Test : Changement d'état vers à-installer
     */
    public function testChangementEtatVersAInstaller(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();

        // Changer l'état
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'à-installer'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals('à-installer', $saModifie->getEtat());
    }

    /**
     * Test : Changement d'état vers à-désinstaller
     */
    public function testChangementEtatVersADesinstaller(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();

        // Changer l'état
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'à-désinstaller'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals('à-désinstaller', $saModifie->getEtat());
    }

    /**
     * Test : Changement d'état vers à-réparer
     */
    public function testChangementEtatVersARéparer(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-hs');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $saId = $sa->getId();

        // Changer l'état
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'à-réparer'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals('à-réparer', $saModifie->getEtat());
    }

    /**
     * Test : Échec changement d'état vers état invalide
     */
    public function testEchecChangementEtatInvalide(): void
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

        // Tenter de changer vers un état invalide
        $this->client->request('POST', '/info-sa/' . $saId, [
            'action' => 'changer_etat',
            'etat' => 'etat-invalide'
        ]);

        $this->assertResponseRedirects('/info-sa/' . $saId);

        // Vérifier que l'état n'a pas changé
        $this->entityManager->clear();
        $saInchange = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
        $this->assertEquals($etatInitial, $saInchange->getEtat());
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

    /**
     * Test : Tous les états valides sont acceptés
     */
    public function testTousLesEtatsValidesAcceptes(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $etatsValides = [
            'stock-disponible',
            'stock-hs',
            'installé-opérationnel',
            'installé-hs',
            'à-installer',
            'à-désinstaller',
            'à-réparer'
        ];

        foreach ($etatsValides as $etat) {
            // Créer un SA
            $sa = new SystemeAcquisition();
            $sa->setDateCreation(new \DateTime());
            $sa->setEtat('stock-disponible');
            $this->entityManager->persist($sa);
            $this->entityManager->flush();

            $saId = $sa->getId();

            // Changer l'état
            $this->client->request('POST', '/info-sa/' . $saId, [
                'action' => 'changer_etat',
                'etat' => $etat
            ]);

            $this->assertResponseRedirects('/info-sa/' . $saId);

            // Vérifier le changement
            $this->entityManager->clear();
            $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($saId);
            $this->assertEquals($etat, $saModifie->getEtat());
        }
    }
}
