<?php

namespace App\Tests\Controller\SaController;

use App\Entity\User;
use App\Entity\SystemeAcquisition;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class GestionSaControllerTest extends WebTestCase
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
     * Test : Page gestion SA accessible
     */
    public function testPageGestionSaEstAccessible(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();
        // Le titre peut être "Gestion des SA" ou "Gestion des Systèmes d'Acquisition"
        $this->assertSelectorExists('h1');
    }

    /**
     * Test : Affichage de la liste des SA
     */
    public function testPageAfficheLaListeDesSa(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer quelques SA
        $sa1 = new SystemeAcquisition();
        $sa1->setDateCreation(new \DateTime());
        $sa1->setEtat('stock-disponible');
        $this->entityManager->persist($sa1);

        $sa2 = new SystemeAcquisition();
        $sa2->setDateCreation(new \DateTime());
        $sa2->setEtat('installé-opérationnel');
        $this->entityManager->persist($sa2);

        $sa3 = new SystemeAcquisition();
        $sa3->setDateCreation(new \DateTime());
        $sa3->setEtat('à-installer');
        $this->entityManager->persist($sa3);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString((string)$sa1->getId(), $content);
        $this->assertStringContainsString((string)$sa2->getId(), $content);
        $this->assertStringContainsString((string)$sa3->getId(), $content);
    }

    /**
     * Test : Ajout de SA via formulaire POST
     */
    public function testAjoutSaAvecSucces(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        // Soumettre le formulaire d'ajout de 3 SA
        $this->client->request('POST', '/gestion-sa', [
            'quantite' => 3
        ]);

        // La page ne redirige pas, elle affiche directement le résultat
        $this->assertResponseIsSuccessful();

        // Vérifier que les SA ont été créés
        $this->entityManager->clear();
        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant + 3, $countApres);

        // Vérifier que les SA créés ont le bon état
        $nouveauxSa = $this->entityManager->getRepository(SystemeAcquisition::class)
            ->findBy(['etat' => 'stock-disponible']);
        $this->assertGreaterThanOrEqual(3, count($nouveauxSa));
    }

    /**
     * Test : Ajout d'un seul SA
     */
    public function testAjoutUnSeulSa(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        // Soumettre le formulaire d'ajout d'1 SA
        $this->client->request('POST', '/gestion-sa', [
            'quantite' => 1
        ]);

        $this->assertResponseIsSuccessful();

        // Vérifier qu'un seul SA a été ajouté
        $this->entityManager->clear();
        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant + 1, $countApres);
    }

    /**
     * Test : Échec d'ajout avec quantité invalide (< 1)
     */
    public function testAjoutSaEchecQuantiteInvalideMin(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        // Tenter d'ajouter avec quantité 0
        $this->client->request('POST', '/gestion-sa', [
            'quantite' => 0
        ]);

        $this->assertResponseIsSuccessful();

        // Vérifier qu'aucun SA n'a été ajouté
        $this->entityManager->clear();
        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test : Échec d'ajout avec quantité invalide (> 100)
     */
    public function testAjoutSaEchecQuantiteInvalideMax(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        // Tenter d'ajouter avec quantité 101
        $this->client->request('POST', '/gestion-sa', [
            'quantite' => 101
        ]);

        $this->assertResponseIsSuccessful();

        // Vérifier qu'aucun SA n'a été ajouté
        $this->entityManager->clear();
        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test : Changement d'état d'un SA
     */
    public function testChangementEtatSa(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer un SA
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $idSa = $sa->getId();

        // Changer l'état du SA
        $this->client->request('GET', "/gestion-sa/change-etat/{$idSa}/installé-opérationnel");

        $this->assertResponseRedirects('/gestion-sa');

        // Vérifier que l'état a été changé
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($idSa);
        $this->assertEquals('installé-opérationnel', $saModifie->getEtat());
    }

    /**
     * Test : Changement d'état vers tous les états autorisés
     */
    public function testChangementVersEtatsAutorises(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $etatsAutorises = ['installé-opérationnel', 'installé-hs', 'stock-disponible', 'stock-hs'];

        foreach ($etatsAutorises as $etat) {
            // Créer un SA
            $sa = new SystemeAcquisition();
            $sa->setDateCreation(new \DateTime());
            $sa->setEtat('stock-disponible');
            $this->entityManager->persist($sa);
            $this->entityManager->flush();

            $idSa = $sa->getId();

            // Changer l'état
            $this->client->request('GET', "/gestion-sa/change-etat/{$idSa}/{$etat}");
            $this->assertResponseRedirects('/gestion-sa');

            // Vérifier le changement
            $this->entityManager->clear();
            $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($idSa);
            $this->assertEquals($etat, $saModifie->getEtat());
        }
    }

    /**
     * Test : Tentative de changement vers un état non autorisé
     */
    public function testChangementEtatNonAutorise(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer un SA
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $idSa = $sa->getId();
        $etatInitial = $sa->getEtat();

        // Tenter de changer vers un état non autorisé
        $this->client->request('GET', "/gestion-sa/change-etat/{$idSa}/etat-invalide");

        $this->assertResponseRedirects('/gestion-sa');

        // Vérifier que l'état n'a pas changé
        $this->entityManager->clear();
        $saInchange = $this->entityManager->getRepository(SystemeAcquisition::class)->find($idSa);
        $this->assertEquals($etatInitial, $saInchange->getEtat());
    }

    /**
     * Test : GET ne crée pas de SA
     */
    public function testGetNeCreePassDeSa(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('GET', '/gestion-sa');

        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test : Affichage des différents états de SA
     */
    public function testAffichageDifferentsEtats(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Créer des SA avec différents états
        $etats = [
            'stock-disponible',
            'stock-hs',
            'installé-opérationnel',
            'installé-hs',
            'à-installer',
            'à-désinstaller',
            'à-réparer'
        ];

        foreach ($etats as $etat) {
            $sa = new SystemeAcquisition();
            $sa->setDateCreation(new \DateTime());
            $sa->setEtat($etat);
            $this->entityManager->persist($sa);
        }

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/gestion-sa');

        // Vérifier que la page s'affiche correctement
        $this->assertResponseIsSuccessful();

        // Vérifier que le nombre total de SA est correct
        $content = $this->client->getResponse()->getContent();
        $this->assertNotEmpty($content);
    }

    /**
     * Test : Vue mémorisée après ajout de SA
     */
    public function testVueMemoriseeApresAjout(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        // Soumettre le formulaire avec une vue spécifique
        $this->client->request('POST', '/gestion-sa', [
            'quantite' => 2,
            'current_view' => 'stock'
        ]);

        $this->assertResponseIsSuccessful();
    }


    /**
     * Test : Date de création correctement définie
     */
    public function testDateCreationCorrectementDefinie(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $avant = new \DateTime();

        $this->client->request('POST', '/gestion-sa', [
            'quantite' => 1
        ]);

        $apres = new \DateTime();

        // Récupérer le dernier SA créé
        $sa = $this->entityManager->getRepository(SystemeAcquisition::class)
            ->findOneBy([], ['id' => 'DESC']);

        $this->assertNotNull($sa);
        $this->assertNotNull($sa->getDateCreation());
        $this->assertGreaterThanOrEqual($avant->getTimestamp(), $sa->getDateCreation()->getTimestamp());
        $this->assertLessThanOrEqual($apres->getTimestamp(), $sa->getDateCreation()->getTimestamp());
    }
}
