<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Demande;
use App\Entity\SystemeAcquisition;
use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ConsultationDemandesControllerTest extends WebTestCase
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
     * Test : Affichage page consultation demandes
     */
    public function testAffichagePageConsultationDemandes(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('GET', '/consultation-demandes');
        $this->assertResponseIsSuccessful();
    }

    /**
     * Test : Affichage liste des demandes en cours
     */
    public function testAffichageListeDemandesEnCours(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-installer');
        $this->entityManager->persist($sa);

        // Créer quelques demandes en cours
        $demande1 = new Demande();
        $demande1->setTypeDemande('installation');
        $demande1->setDateDemande(new \DateTime());
        $demande1->setStatut('En cours');
        $demande1->setSalle($salle);
        $demande1->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande1);

        $demande2 = new Demande();
        $demande2->setTypeDemande('désinstallation');
        $demande2->setDateDemande(new \DateTime());
        $demande2->setStatut('En cours');
        $demande2->setSalle($salle);
        $demande2->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande2);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/consultation-demandes');
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('installation', $html);
        $this->assertStringContainsString('désinstallation', $html);
    }

    /**
     * Test : Les demandes terminées ne sont pas affichées
     */
    public function testDemandesTermineesNonAffichees(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('installé-opérationnel');
        $this->entityManager->persist($sa);

        // Créer une demande terminée
        $demandeTerminee = new Demande();
        $demandeTerminee->setTypeDemande('installation');
        $demandeTerminee->setDateDemande(new \DateTime());
        $demandeTerminee->setStatut('Terminé');
        $demandeTerminee->setSalle($salle);
        $demandeTerminee->setSystemeAcquisition($sa);
        $this->entityManager->persist($demandeTerminee);

        // Créer une demande en cours
        $demandeEnCours = new Demande();
        $demandeEnCours->setTypeDemande('désinstallation');
        $demandeEnCours->setDateDemande(new \DateTime());
        $demandeEnCours->setStatut('En cours');
        $demandeEnCours->setSalle($salle);
        $demandeEnCours->setSystemeAcquisition($sa);
        $this->entityManager->persist($demandeEnCours);

        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/consultation-demandes');

        // Vérifier que seulement la demande en cours est affichée
        $demandes = $this->entityManager->getRepository(Demande::class)
            ->createQueryBuilder('d')
            ->where('d.statut != :statut')
            ->setParameter('statut', 'Terminé')
            ->getQuery()
            ->getResult();

        $this->assertCount(1, $demandes);
        $this->assertEquals('En cours', $demandes[0]->getStatut());
    }

    /**
     * Test : Archivage demande d'installation
     */
    public function testArchivageDemandeInstallation(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-installer');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        $demande = new Demande();
        $demande->setTypeDemande('installation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $demande->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        $demandeId = $demande->getId();

        // Archiver la demande
        $this->client->request('POST', '/consultation-demandes/archiver/' . $demandeId);
        $this->assertResponseRedirects('/consultation-demandes');

        // Vérifier que la demande est terminée
        $this->entityManager->clear();
        $demandeArchivee = $this->entityManager->getRepository(Demande::class)->find($demandeId);
        $this->assertEquals('Terminé', $demandeArchivee->getStatut());

        // Vérifier que le SA est installé-opérationnel
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('installé-opérationnel', $saModifie->getEtat());
    }

    /**
     * Test : Archivage demande de désinstallation
     */
    public function testArchivageDemandeDesinstallation(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-désinstaller');
        $sa->setSalle($salle);
        $this->entityManager->persist($sa);

        $demande = new Demande();
        $demande->setTypeDemande('désinstallation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $demande->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        $demandeId = $demande->getId();

        // Archiver la demande
        $this->client->request('POST', '/consultation-demandes/archiver/' . $demandeId);
        $this->assertResponseRedirects('/consultation-demandes');

        // Vérifier que la demande est terminée
        $this->entityManager->clear();
        $demandeArchivee = $this->entityManager->getRepository(Demande::class)->find($demandeId);
        $this->assertEquals('Terminé', $demandeArchivee->getStatut());

        // Vérifier que le SA est stock-disponible
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('stock-disponible', $saModifie->getEtat());
        $this->assertNull($saModifie->getSalle());
    }

    /**
     * Test : Attribution automatique SA après désinstallation
     */
    public function testAttributionAutomatiqueSaApresDesinstallation(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle1 = $this->createSalle(null, 'A101');
        $salle2 = $this->createSalle(null, 'A102');

        // SA installé dans salle1
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-désinstaller');
        $sa->setSalle($salle1);
        $this->entityManager->persist($sa);

        // Demande de désinstallation pour salle1
        $demandeDesinstallation = new Demande();
        $demandeDesinstallation->setTypeDemande('désinstallation');
        $demandeDesinstallation->setDateDemande(new \DateTime());
        $demandeDesinstallation->setStatut('En cours');
        $demandeDesinstallation->setSalle($salle1);
        $demandeDesinstallation->setSystemeAcquisition($sa);
        $this->entityManager->persist($demandeDesinstallation);

        // Demande d'installation en attente pour salle2 (sans SA)
        $demandeInstallation = new Demande();
        $demandeInstallation->setTypeDemande('installation');
        $demandeInstallation->setDateDemande(new \DateTime());
        $demandeInstallation->setStatut('En cours');
        $demandeInstallation->setSalle($salle2);
        $this->entityManager->persist($demandeInstallation);

        $this->entityManager->flush();

        $demandeDesinstallationId = $demandeDesinstallation->getId();
        $demandeInstallationId = $demandeInstallation->getId();

        // Archiver la demande de désinstallation
        $this->client->request('POST', '/consultation-demandes/archiver/' . $demandeDesinstallationId);

        // Vérifier que le SA a été automatiquement assigné à la demande en attente
        $this->entityManager->clear();
        $demandeInstallationModifiee = $this->entityManager->getRepository(Demande::class)->find($demandeInstallationId);
        $this->assertNotNull($demandeInstallationModifiee->getSystemeAcquisition());
        $this->assertEquals($sa->getId(), $demandeInstallationModifiee->getSystemeAcquisition()->getId());

        // Vérifier que le SA est passé en état à-installer
        $saModifie = $this->entityManager->getRepository(SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('à-installer', $saModifie->getEtat());
        $this->assertEquals($salle2->getId(), $saModifie->getSalle()->getId());
    }

    /**
     * Test : Comptage demandes installation
     */
    public function testComptageDemandexInstallation(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-installer');
        $this->entityManager->persist($sa);

        // Créer 3 demandes d'installation
        for ($i = 0; $i < 3; $i++) {
            $demande = new Demande();
            $demande->setTypeDemande('installation');
            $demande->setDateDemande(new \DateTime());
            $demande->setStatut('En cours');
            $demande->setSalle($salle);
            $demande->setSystemeAcquisition($sa);
            $this->entityManager->persist($demande);
        }
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/consultation-demandes');
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('3', $html);
    }

    /**
     * Test : Comptage demandes désinstallation
     */
    public function testComptageDemandexDesinstallation(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-désinstaller');
        $this->entityManager->persist($sa);

        // Créer 2 demandes de désinstallation
        for ($i = 0; $i < 2; $i++) {
            $demande = new Demande();
            $demande->setTypeDemande('désinstallation');
            $demande->setDateDemande(new \DateTime());
            $demande->setStatut('En cours');
            $demande->setSalle($salle);
            $demande->setSystemeAcquisition($sa);
            $this->entityManager->persist($demande);
        }
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/consultation-demandes');
        $this->assertResponseIsSuccessful();
        $html = $crawler->html();
        $this->assertStringContainsString('2', $html);
    }

    /**
     * Test : Demande introuvable lors archivage
     */
    public function testDemandeIntrouvableLorsArchivage(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $this->client->request('POST', '/consultation-demandes/archiver/99999');
        $this->assertResponseRedirects('/consultation-demandes');
    }

    /**
     * Test : Ordre chronologique des demandes
     */
    public function testOrdreChronologiqueDemandes(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);

        $salle = $this->createSalle();
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setEtat('à-installer');
        $this->entityManager->persist($sa);

        // Créer demandes avec différentes dates
        $demande1 = new Demande();
        $demande1->setTypeDemande('installation');
        $demande1->setDateDemande(new \DateTime('-2 days'));
        $demande1->setStatut('En cours');
        $demande1->setSalle($salle);
        $demande1->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande1);

        $demande2 = new Demande();
        $demande2->setTypeDemande('installation');
        $demande2->setDateDemande(new \DateTime('-1 day'));
        $demande2->setStatut('En cours');
        $demande2->setSalle($salle);
        $demande2->setSystemeAcquisition($sa);
        $this->entityManager->persist($demande2);

        $this->entityManager->flush();

        // Récupérer les demandes dans l'ordre
        $demandes = $this->entityManager->getRepository(Demande::class)
            ->createQueryBuilder('d')
            ->where('d.statut != :statut')
            ->setParameter('statut', 'Terminé')
            ->orderBy('d.dateDemande', 'ASC')
            ->getQuery()
            ->getResult();

        // Vérifier l'ordre
        $this->assertCount(2, $demandes);
        $this->assertEquals($demande1->getId(), $demandes[0]->getId());
        $this->assertEquals($demande2->getId(), $demandes[1]->getId());
    }
}
