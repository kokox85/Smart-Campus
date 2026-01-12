<?php

namespace App\Tests\Controller\SalleController;

use App\Entity\User;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use App\Entity\SystemeAcquisition;
use App\Entity\Demande;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class InfoSalleControllerTest extends WebTestCase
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
     * Méthode helper pour créer un utilisateur CM
     */
    private function createCM(): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail('cm@test.com');
        $user->setPassword($hasher->hashPassword($user, 'password123'));
        $user->setRoles(['ROLE_CM']);
        $user->setNom('Test');
        $user->setPrenom('CM');

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Méthode helper pour créer un batiment
     */
    private function createBatiment(): Batiment
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment('Batiment Test');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('12345');

        $this->entityManager->persist($batiment);
        $this->entityManager->flush();

        return $batiment;
    }

    /**
     * Méthode helper pour créer un étage
     */
    private function createEtage(?Batiment $batiment = null): Etage
    {
        if (!$batiment) {
            $batiment = $this->createBatiment();
        }

        $etage = new Etage();
        $etage->setNumeroEtage(1);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);

        $this->entityManager->persist($etage);
        $this->entityManager->flush();

        return $etage;
    }

    /**
     * Méthode helper pour créer une salle
     */
    private function createSalle(?Etage $etage = null, string $nom = 'A101'): Salle
    {
        if (!$etage) {
            $etage = $this->createEtage();
        }

        $salle = new Salle();
        $salle->setNomSalle($nom);
        $salle->setNombreFenetre(2);
        $salle->setExposition('Nord');
        $salle->setEtage($etage);

        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        return $salle;
    }

    /**
     * Test : Salle inexistante renvoie 404
     */
    public function testSalleInexistanteRenvoie404(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $this->client->request('GET', '/info-salle/SalleInexistante');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Test : Affichage page info salle avec succès
     */
    public function testAffichagePageInfoSalleAvecSucces(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        $this->client->request('GET', '/info-salle/A101');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'A101');
    }

    /**
     * Test : Création demande d'installation avec SA disponible
     */
    public function testCreationDemandeInstallationAvecSaDisponible(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer un SA disponible
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        // Soumettre la demande d'installation
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'installer'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier que la demande a été créée
        $demande = $this->entityManager->getRepository(Demande::class)
            ->findOneBy(['salle' => $salle, 'typeDemande' => 'installation']);
        $this->assertNotNull($demande);
        $this->assertEquals('En cours', $demande->getStatut());

        // Vérifier que le SA est passé en état à-installer
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('à-installer', $saModifie->getEtat());
    }

    /**
     * Test : Création demande d'installation sans SA disponible
     */
    public function testCreationDemandeInstallationSansSaDisponible(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Soumettre la demande d'installation (sans SA disponible)
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'installer'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier qu'aucune demande n'a été créée
        $demande = $this->entityManager->getRepository(Demande::class)
            ->findOneBy(['salle' => $salle]);
        $this->assertNull($demande);
    }

    /**
     * Test : Création demande d'installation en attente (avec demande de désinstallation en cours)
     */
    public function testCreationDemandeInstallationEnAttente(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $salle2 = $this->createSalle(null, 'B101');

        // Créer un SA installé dans une autre salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle2);
        $this->entityManager->persist($sa);

        // Créer une demande de désinstallation en cours
        $demandeDesinstallation = new Demande();
        $demandeDesinstallation->setTypeDemande('désinstallation');
        $demandeDesinstallation->setDateDemande(new \DateTime());
        $demandeDesinstallation->setStatut('En cours');
        $demandeDesinstallation->setSalle($salle2);
        $demandeDesinstallation->setSystemeAcquisition($sa);
        $this->entityManager->persist($demandeDesinstallation);
        $this->entityManager->flush();

        // Soumettre la demande d'installation
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'installer'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier qu'une demande en attente a été créée
        $demande = $this->entityManager->getRepository(Demande::class)
            ->findOneBy(['salle' => $salle, 'typeDemande' => 'installation']);
        $this->assertNotNull($demande);
        $this->assertEquals('En cours', $demande->getStatut());
        $this->assertNull($demande->getSystemeAcquisition());
    }

    /**
     * Test : Échec création demande d'installation si SA déjà installé
     */
    public function testEchecCreationDemandeInstallationSiSaDejaInstalle(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer un SA déjà installé dans cette salle
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        // Tenter de créer une demande d'installation
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'installer'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier qu'aucune nouvelle demande n'a été créée
        $demandes = $this->entityManager->getRepository(Demande::class)
            ->findBy(['salle' => $salle]);
        $this->assertCount(0, $demandes);
    }

    /**
     * Test : Échec création demande d'installation si demande déjà en cours
     */
    public function testEchecCreationDemandeInstallationSiDemandeDejaEnCours(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer un SA disponible
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('stock-disponible');
        $this->entityManager->persist($sa);

        // Créer une demande d'installation déjà en cours
        $demande = new Demande();
        $demande->setTypeDemande('installation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        // Rafraîchir la salle pour que la relation soit bien chargée
        $this->entityManager->refresh($salle);
        $salleId = $salle->getId();

        // Vérifier qu'on a bien 1 demande avant le POST
        $demandesAvant = $this->entityManager->getRepository(Demande::class)
            ->findBy(['salle' => $salle]);
        $this->assertCount(1, $demandesAvant, 'Devrait avoir exactement 1 demande avant le POST');

        // Tenter de créer une nouvelle demande d'installation
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'installer'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier qu'il n'y a toujours qu'une seule demande
        $this->entityManager->clear();
        $salleRefresh = $this->entityManager->getRepository(Salle::class)->find($salleId);
        $demandes = $this->entityManager->getRepository(Demande::class)
            ->findBy(['salle' => $salleRefresh]);
        $this->assertCount(1, $demandes);
    }

    /**
     * Test : Création demande de désinstallation avec succès
     */
    public function testCreationDemandeDesinstallationAvecSucces(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer un SA installé
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        // Rafraîchir la salle pour que la relation soit bien chargée
        $this->entityManager->refresh($salle);

        // Soumettre la demande de désinstallation
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'desinstaller'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier que la demande a été créée
        $this->entityManager->clear();
        $demande = $this->entityManager->getRepository(Demande::class)
            ->findOneBy(['salle' => $salle, 'typeDemande' => 'désinstallation']);
        $this->assertNotNull($demande);
        $this->assertEquals('En cours', $demande->getStatut());

        // Vérifier que le SA est passé en état à-désinstaller
        $this->entityManager->clear();
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('à-désinstaller', $saModifie->getEtat());
    }

    /**
     * Test : Échec création demande de désinstallation si aucun SA installé
     */
    public function testEchecCreationDemandeDesinstallationSiAucunSaInstalle(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Tenter de créer une demande de désinstallation
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'desinstaller'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier qu'aucune demande n'a été créée
        $demandes = $this->entityManager->getRepository(Demande::class)
            ->findBy(['salle' => $salle]);
        $this->assertCount(0, $demandes);
    }

    /**
     * Test : Échec création demande de désinstallation si demande déjà en cours
     */
    public function testEchecCreationDemandeDesinstallationSiDemandeDejaEnCours(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer un SA installé
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        // Créer une demande de désinstallation déjà en cours
        $demande = new Demande();
        $demande->setTypeDemande('désinstallation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $demande->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        // Tenter de créer une nouvelle demande de désinstallation
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'desinstaller'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier qu'il n'y a toujours qu'une seule demande
        $demandes = $this->entityManager->getRepository(Demande::class)
            ->findBy(['salle' => $salle]);
        $this->assertCount(1, $demandes);
    }

    /**
     * Test : Annulation d'une demande en cours
     */
    public function testAnnulationDemandeEnCours(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer un SA en état à-installer
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-installer');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        // Créer une demande d'installation en cours
        $demande = new Demande();
        $demande->setTypeDemande('installation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $demande->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        $demandeId = $demande->getId();

        // Annuler la demande
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'annuler'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier que la demande a été supprimée
        $this->entityManager->clear();
        $demandeSupprimee = $this->entityManager->getRepository(Demande::class)->find($demandeId);
        $this->assertNull($demandeSupprimee);

        // Vérifier que le SA est remis en stock-disponible
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('stock-disponible', $saModifie->getEtat());
        $this->assertNull($saModifie->getSalle());
    }

    /**
     * Test : Suppression d'une salle avec succès
     */
    public function testSuppressionSalleAvecSucces(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $salleId = $salle->getId();

        // Supprimer la salle
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'supprimer'
        ]);

        $this->assertResponseRedirects('/gestion-salle');

        // Vérifier que la salle a été supprimée
        $this->entityManager->clear();
        $salleSupprimee = $this->entityManager->getRepository(Salle::class)->find($salleId);
        $this->assertNull($salleSupprimee);
    }

    /**
     * Test : Échec suppression salle si demande en cours
     */
    public function testEchecSuppressionSalleSiDemandeEnCours(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer une demande en cours
        $demande = new Demande();
        $demande->setTypeDemande('installation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        $salleId = $salle->getId();

        // Tenter de supprimer la salle
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'supprimer'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier que la salle n'a pas été supprimée
        $this->entityManager->clear();
        $salleNonSupprimee = $this->entityManager->getRepository(Salle::class)->find($salleId);
        $this->assertNotNull($salleNonSupprimee);
    }

    /**
     * Test : Échec suppression salle si SA installé
     */
    public function testEchecSuppressionSalleSiSaInstalle(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer un SA installé
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        $salleId = $salle->getId();

        // Tenter de supprimer la salle
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'supprimer'
        ]);

        $this->assertResponseRedirects('/info-salle/A101');

        // Vérifier que la salle n'a pas été supprimée
        $this->entityManager->clear();
        $salleNonSupprimee = $this->entityManager->getRepository(Salle::class)->find($salleId);
        $this->assertNotNull($salleNonSupprimee);
    }

    /**
     * Test : Affichage du nombre de SA disponibles
     */
    public function testAffichageNombreSaDisponibles(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();

        // Créer quelques SA disponibles
        for ($i = 0; $i < 3; $i++) {
            $sa = new SystemeAcquisition();
            $sa->setDateCreation(new \DateTime());
            $sa->setEtat('stock-disponible');
            $this->entityManager->persist($sa);
        }
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/info-salle/A101');

        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('3', $html);
    }

    /**
     * Test : Affichage du nombre de SA bientôt disponibles
     */
    public function testAffichageNombreSaBientotDisponibles(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $salle2 = $this->createSalle(null, 'B101');

        // Créer un SA installé
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $sa->setSalle($salle2);
        $this->entityManager->persist($sa);

        // Créer une demande de désinstallation en cours
        $demande = new Demande();
        $demande->setTypeDemande('désinstallation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle2);
        $demande->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/info-salle/A101');

        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('1', $html);
    }
}
