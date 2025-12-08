<?php

namespace App\Tests\Controller\SalleController;

use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Entity\Demande;
use App\Entity\Batiment;
use App\Entity\Etage;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class InfoSalleControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get('doctrine')->getManager();
        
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
        // Supprimer d'abord les demandes (dépendantes des salles et SA)
        $demandes = $this->entityManager->getRepository(Demande::class)->findAll();
        foreach ($demandes as $demande) {
            $this->entityManager->remove($demande);
        }
        $this->entityManager->flush();

        // Ensuite supprimer les salles
        $salles = $this->entityManager->getRepository(Salle::class)->findAll();
        foreach ($salles as $salle) {
            $this->entityManager->remove($salle);
        }
        $this->entityManager->flush();

        // Enfin supprimer tous les SA
        $systemes = $this->entityManager->getRepository(SystemeAcquisition::class)->findAll();
        foreach ($systemes as $systeme) {
            $this->entityManager->remove($systeme);
        }
        $this->entityManager->flush();
        
        $this->entityManager->clear();
    }

    /**
     * Méthode helper pour créer une salle dans la base de données
     */
    private function createSalle(string $nomSalle = 'TestSalle', int $numeroEtage = 1, int $nbFenetres = 2): Salle
    {
        // Créer un bâtiment si nécessaire
        $batiment = new Batiment();
        $batiment->setNomBatiment('Batiment A');
        $batiment->setNombreEtage(3);
        $batiment->setNombreSalle(10);
        $batiment->setAdresse('123 Rue Test');
        $batiment->setVille('Test City');
        $batiment->setCodePostal('75001');
        $this->entityManager->persist($batiment);
        
        // Créer un étage
        $etage = new Etage();
        $etage->setNumeroEtage($numeroEtage);
        $etage->setNombreSalle(5);
        $etage->setBatiment($batiment);
        $this->entityManager->persist($etage);
        
        // Créer la salle
        $salle = new Salle();
        $salle->setNomSalle($nomSalle);
        $salle->setEtage($etage);
        $salle->setNombreFenetre($nbFenetres);
        $salle->setExposition('Sud');

        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        return $salle;
    }

    /**
     * Méthode helper pour créer un SA dans la base de données
     */
    private function createSa(string $statut = 'Inactif', string $statutMaintenance = 'fonctionnel'): SystemeAcquisition
    {
        $sa = new SystemeAcquisition();
        $sa->setStatut($statut);
        $sa->setStatutMaintenance($statutMaintenance);
        $sa->setDateCreation(new \DateTime());

        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        return $sa;
    }

    /**
     * Méthode helper pour créer une demande dans la base de données
     */
    private function createDemande(Salle $salle, ?SystemeAcquisition $sa, string $type, string $statut = 'En cours'): Demande
    {
        $demande = new Demande();
        $demande->setTypeDemande($type);
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut($statut);
        $demande->setSalle($salle);
        if ($sa !== null) {
            $demande->setSystemeAcquisition($sa);
            
            // Simuler le comportement du contrôleur
            if ($type === 'installation') {
                $sa->setSalle($salle);
                $sa->setStatut('En test');
                $this->entityManager->persist($sa);
            }
        }

        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        return $demande;
    }

    /**
     * Test l'affichage de la page GET /info-salle/{nomSalle}
     */
    public function testPageInfoSalleEstAccessible(): void
    {
        $salle = $this->createSalle('D206');

        $this->client->request('GET', '/info-salle/D206');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'D206');
    }

    /**
     * Test l'affichage d'une salle inexistante
     */
    public function testPageInfoSalleInexistante(): void
    {
        $this->client->request('GET', '/info-salle/SalleInexistante123');

        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Test l'affichage des informations d'une salle sans SA installé
     */
    public function testAffichageSalleSansSa(): void
    {
        $salle = $this->createSalle('A101', 1, 3);

        $this->client->request('GET', '/info-salle/A101');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'A101');
        $this->assertSelectorTextContains('body', 'Aucun SA n\'est installé dans la salle A101');
    }

    /**
     * Test l'affichage d'une salle avec SA installé
     */
    public function testAffichageSalleAvecSaInstalle(): void
    {
        $salle = $this->createSalle('B202');
        $sa = $this->createSa('Actif');
        
        $sa->setSalle($salle);
        $salle->addSystemeAcquisition($sa);
        $this->entityManager->flush();

        $this->client->request('GET', '/info-salle/B202');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'B202');
    }

    /**
     * Test la création d'une demande d'installation
     */
    public function testCreerDemandeInstallation(): void
    {
        $salle = $this->createSalle('C303');
        $sa = $this->createSa('Inactif');
        $salleId = $salle->getId();

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Soumettre le formulaire d'installation
        $this->client->request('POST', '/info-salle/C303', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/C303');
        $this->client->followRedirect();

        // Vérifier le message de succès
        $this->assertSelectorExists('.alert.alert-success');
        $this->assertSelectorTextContains('.alert.alert-success', 'Demande d\'installation créée avec succès');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'une demande a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant + 1, $countApres);

        // Vérifier les propriétés de la demande
        $salleRefresh = $em->getRepository(Salle::class)->find($salleId);
        $demande = $em->getRepository(Demande::class)
            ->findOneBy(['salle' => $salleRefresh], ['id' => 'DESC']);
        
        $this->assertNotNull($demande);
        $this->assertEquals('installation', $demande->getTypeDemande());
        $this->assertEquals('En cours', $demande->getStatut());
        $this->assertEquals($salleId, $demande->getSalle()->getId());
    }

    /**
     * Test la création d'une demande d'installation sans SA disponible
     */
    public function testCreerDemandeInstallationSansSaDisponible(): void
    {
        $salle = $this->createSalle('D404');

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Soumettre le formulaire d'installation
        $this->client->request('POST', '/info-salle/D404', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/D404');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Aucun système d\'acquisition disponible');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'aucune demande n'a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test la création d'une demande d'installation alors qu'un SA est déjà installé
     */
    public function testCreerDemandeInstallationAvecSaDejaInstalle(): void
    {
        $salle = $this->createSalle('E505');
        $sa = $this->createSa('Actif');
        $sa->setSalle($salle);
        $salle->addSystemeAcquisition($sa);
        $this->entityManager->flush();

        // Créer un autre SA inactif disponible
        $saDisponible = $this->createSa('Inactif');

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Soumettre le formulaire d'installation
        $this->client->request('POST', '/info-salle/E505', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/E505');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Un système d\'acquisition est déjà installé dans cette salle');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'aucune demande n'a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test la création d'une demande de désinstallation
     */
    public function testCreerDemandeDesinstallation(): void
    {
        $salle = $this->createSalle('F606');
        $sa = $this->createSa('Actif');
        $sa->setSalle($salle);
        $salle->addSystemeAcquisition($sa);
        $this->entityManager->flush();
        $salleId = $salle->getId();

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Soumettre le formulaire de désinstallation
        $this->client->request('POST', '/info-salle/F606', [
            'action' => 'desinstaller'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/F606');
        $this->client->followRedirect();

        // Vérifier le message de succès
        $this->assertSelectorExists('.alert.alert-success');
        $this->assertSelectorTextContains('.alert.alert-success', 'Demande de désinstallation créée avec succès');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'une demande a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant + 1, $countApres);

        // Vérifier les propriétés de la demande
        $salleRefresh = $em->getRepository(Salle::class)->find($salleId);
        $demande = $em->getRepository(Demande::class)
            ->findOneBy(['salle' => $salleRefresh], ['id' => 'DESC']);
        
        $this->assertNotNull($demande);
        $this->assertEquals('désinstallation', $demande->getTypeDemande());
        $this->assertEquals('En cours', $demande->getStatut());
    }

    /**
     * Test la création d'une demande de désinstallation sans SA installé
     */
    public function testCreerDemandeDesinstallationSansSaInstalle(): void
    {
        $salle = $this->createSalle('G707');

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Soumettre le formulaire de désinstallation
        $this->client->request('POST', '/info-salle/G707', [
            'action' => 'desinstaller'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/G707');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Aucun système d\'acquisition n\'est installé dans cette salle');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'aucune demande n'a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test l'annulation d'une demande en cours
     */
    public function testAnnulerDemandeEnCours(): void
    {
        $salle = $this->createSalle('H808');
        $sa = $this->createSa('Inactif');
        $demande = $this->createDemande($salle, $sa, 'Installation', 'En cours');
        $demandeId = $demande->getId();

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Clear l'entity manager pour forcer le rechargement depuis la BD
        $this->entityManager->clear();

        // Soumettre le formulaire d'annulation
        $this->client->request('POST', '/info-salle/H808', [
            'action' => 'annuler'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/H808');
        $this->client->followRedirect();

        // Vérifier le message de succès
        $this->assertSelectorExists('.alert.alert-success');
        $this->assertSelectorTextContains('.alert.alert-success', 'Demande annulée avec succès');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier que la demande a été supprimée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant - 1, $countApres);

        // Vérifier que la demande n'existe plus
        $demandeSupprimer = $em->getRepository(Demande::class)->find($demandeId);
        $this->assertNull($demandeSupprimer);
    }

    /**
     * Test l'impossibilité de créer une nouvelle demande quand une demande est en cours
     */
    public function testCreerDemandeQuandDemandeEnCours(): void
    {
        $salle = $this->createSalle('I909');
        $sa1 = $this->createSa('Inactif', 'fonctionnel');
        
        // Créer une demande en cours
        $this->createDemande($salle, $sa1, 'installation', 'En cours');

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Clear l'entity manager pour forcer le rechargement depuis la BD
        $this->entityManager->clear();

        // Tenter de créer une nouvelle demande d'installation
        $this->client->request('POST', '/info-salle/I909', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/I909');
        $this->client->followRedirect();

        // Vérifier le message d'erreur - une demande d'installation est déjà en cours
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Une demande d\'installation est déjà en cours');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'aucune nouvelle demande n'a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test la suppression d'une salle sans SA et sans demande
     */
    public function testSupprimerSalleSansSaSansDemande(): void
    {
        $salle = $this->createSalle('J1010');

        // Compter le nombre de salles avant
        $countAvant = $this->entityManager->getRepository(Salle::class)->count([]);

        // Soumettre le formulaire de suppression
        $this->client->request('POST', '/info-salle/J1010', [
            'action' => 'supprimer'
        ]);

        // Vérifier la redirection vers la page de sélection de salle
        $this->assertResponseRedirects('/selectionner-salle');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier que la salle a été supprimée
        $countApres = $em->getRepository(Salle::class)->count([]);
        $this->assertEquals($countAvant - 1, $countApres);
    }

    /**
     * Test l'impossibilité de supprimer une salle avec un SA installé
     */
    public function testSupprimerSalleAvecSaInstalle(): void
    {
        $salle = $this->createSalle('K1111');
        $sa = $this->createSa('Actif');
        $sa->setSalle($salle);
        $salle->addSystemeAcquisition($sa);
        $this->entityManager->flush();

        // Compter le nombre de salles avant
        $countAvant = $this->entityManager->getRepository(Salle::class)->count([]);

        // Soumettre le formulaire de suppression
        $this->client->request('POST', '/info-salle/K1111', [
            'action' => 'supprimer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/K1111');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Impossible de supprimer la salle : un système d\'acquisition est installé');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier que la salle n'a pas été supprimée
        $countApres = $em->getRepository(Salle::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test l'impossibilité de supprimer une salle avec une demande en cours
     */
    public function testSupprimerSalleAvecDemandeEnCours(): void
    {
        $salle = $this->createSalle('L1212');
        $sa = $this->createSa('Inactif');
        $this->createDemande($salle, $sa, 'Installation', 'En cours');

        // Compter le nombre de salles avant
        $countAvant = $this->entityManager->getRepository(Salle::class)->count([]);

        // Clear l'entity manager pour forcer le rechargement depuis la BD
        $this->entityManager->clear();

        // Soumettre le formulaire de suppression
        $this->client->request('POST', '/info-salle/L1212', [
            'action' => 'supprimer'
        ]);

        // Vérifier la redirection - le controller vérifie d'abord les demandes en cours
        $this->assertResponseRedirects('/info-salle/L1212');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Impossible de supprimer la salle : une demande est en cours');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier que la salle n'a pas été supprimée
        $countApres = $em->getRepository(Salle::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test la suppression d'une salle avec des demandes anciennes (non en cours)
     */
    public function testSupprimerSalleAvecDemandesAnciennes(): void
    {
        $salle = $this->createSalle('M1313');
        $sa = $this->createSa('Inactif');
        
        // Créer des demandes terminées
        $this->createDemande($salle, $sa, 'Installation', 'Terminée');
        $this->createDemande($salle, $sa, 'Désinstallation', 'Terminée');

        // Compter le nombre de salles et demandes avant
        $countSallesAvant = $this->entityManager->getRepository(Salle::class)->count([]);
        $countDemandesAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Soumettre le formulaire de suppression
        $this->client->request('POST', '/info-salle/M1313', [
            'action' => 'supprimer'
        ]);

        // Vérifier la redirection vers la page de sélection de salle
        $this->assertResponseRedirects('/selectionner-salle');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier que la salle a été supprimée
        $countSallesApres = $em->getRepository(Salle::class)->count([]);
        $this->assertEquals($countSallesAvant - 1, $countSallesApres);

        // Vérifier que les demandes anciennes ont été supprimées
        $countDemandesApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countDemandesAvant - 2, $countDemandesApres);
    }

    /**
     * Test que la méthode GET n'effectue pas d'action
     */
    public function testGetNEffectuePasAction(): void
    {
        $salle = $this->createSalle('N1414');
        $sa = $this->createSa('Inactif');

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Faire une requête GET (ne devrait pas créer de demande)
        $this->client->request('GET', '/info-salle/N1414');

        $this->assertResponseIsSuccessful();

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'aucune demande n'a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    /**
     * Test la création d'une demande d'installation sans SA disponible mais avec désinstallation en cours
     */
    public function testCreerDemandeInstallationSansStockAvecDesinstallationEnCours(): void
    {
        $salle1 = $this->createSalle('A101');
        $salle2 = $this->createSalle('A102');
        $sa = $this->createSa('Actif');
        $sa->setStatutMaintenance('fonctionnel');
        $sa->setSalle($salle2);
        $this->entityManager->flush();

        // Créer une demande de désinstallation en cours
        $demandeDesinstallation = $this->createDemande($salle2, $sa, 'désinstallation', 'En cours');

        // Compter le nombre de demandes avant
        $countAvant = $this->entityManager->getRepository(Demande::class)->count([]);

        // Clear l'entity manager pour forcer le rechargement depuis la BD
        $this->entityManager->clear();

        // Tenter de créer une demande d'installation (sans SA disponible mais avec désinstallation en cours)
        $this->client->request('POST', '/info-salle/A101', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/A101');
        $this->client->followRedirect();

        // Vérifier le message de succès
        $this->assertSelectorExists('.alert.alert-success');
        $this->assertSelectorTextContains('.alert.alert-success', 'Demande d\'installation créée avec succès');

        // Récupérer un nouveau EntityManager pour voir les changements
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Vérifier qu'une demande a été créée
        $countApres = $em->getRepository(Demande::class)->count([]);
        $this->assertEquals($countAvant + 1, $countApres);

        // Vérifier que la demande créée n'a pas de SA assigné
        $salleRefresh = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => 'A101']);
        $demande = $em->getRepository(Demande::class)
            ->findOneBy(['salle' => $salleRefresh], ['id' => 'DESC']);
        
        $this->assertNotNull($demande);
        $this->assertEquals('installation', $demande->getTypeDemande());
        $this->assertEquals('En cours', $demande->getStatut());
        $this->assertNull($demande->getSystemeAcquisition(), 'Le SA devrait être null car en attente');
    }

    /**
     * Test qu'on NE PEUT PAS créer une demande d'installation sans SA disponible et sans désinstallation en cours
     */
    public function testInstallationSansStockSansDesinstallationEnCours(): void
    {
        // Créer une salle sans SA disponible et sans désinstallation en cours
        $salle = $this->createSalle('B201');

        // Tenter de créer une demande d'installation
        $this->client->request('POST', '/info-salle/B201', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/B201');
        $crawler = $this->client->followRedirect();

        // Vérifier le message d'erreur (utilise 'error' au lieu de 'danger')
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Aucun système d\'acquisition disponible');

        // Vérifier qu'aucune demande n'a été créée
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $salleRefresh = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => 'B201']);
        $demandes = $em->getRepository(Demande::class)->findBy(['salle' => $salleRefresh]);
        
        $this->assertCount(0, $demandes, 'Aucune demande ne devrait être créée sans SA disponible');
    }

    /**
     * Test qu'on NE PEUT PAS installer un SA avec statut_maintenance non fonctionnel
     */
    public function testInstallationSaNonFonctionnel(): void
    {
        // Créer une salle et un SA inactif mais NON fonctionnel
        $salle = $this->createSalle('C301');
        $sa = $this->createSa('Inactif', 'en panne');

        // Tenter de créer une demande d'installation
        $this->client->request('POST', '/info-salle/C301', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/C301');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Aucun système d\'acquisition disponible');

        // Vérifier qu'aucune demande n'a été créée
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $salleRefresh = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => 'C301']);
        $demandes = $em->getRepository(Demande::class)->findBy(['salle' => $salleRefresh]);
        
        $this->assertCount(0, $demandes, 'Aucune demande ne devrait être créée avec un SA non fonctionnel');
    }

    /**
     * Test qu'on NE PEUT PAS créer deux demandes d'installation simultanées pour la même salle
     */
    public function testDeuxDemandesInstallation(): void
    {
        // Créer une salle avec un seul SA disponible
        $salle = $this->createSalle('D401');
        $sa1 = $this->createSa('Inactif', 'fonctionnel');

        // Créer une première demande d'installation
        $demande1 = $this->createDemande($salle, $sa1, 'installation', 'En cours');

        // Clear pour forcer le rechargement depuis la BD
        $this->entityManager->clear();

        // Tenter de créer une deuxième demande d'installation
        $this->client->request('POST', '/info-salle/D401', [
            'action' => 'installer'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/D401');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Une demande d\'installation est déjà en cours');

        // Vérifier qu'il n'y a toujours qu'une seule demande
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $salleRefresh = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => 'D401']);
        $demandes = $em->getRepository(Demande::class)->findBy(['salle' => $salleRefresh]);
        
        $this->assertCount(1, $demandes, 'Une seule demande d\'installation doit exister');
    }

    /**
     * Test qu'on NE PEUT PAS créer deux demandes de désinstallation simultanées pour la même salle
     */
    public function testDeuxDemandesDesinstallation(): void
    {
        // Créer une salle avec un SA actif
        $salle = $this->createSalle('E501');
        $sa = $this->createSa('Actif', 'fonctionnel');
        $sa->setSalle($salle);
        $this->entityManager->flush();

        // Créer une première demande de désinstallation
        $demande1 = $this->createDemande($salle, $sa, 'désinstallation', 'En cours');

        // Clear pour forcer le rechargement
        $this->entityManager->clear();

        // Tenter de créer une deuxième demande de désinstallation
        $this->client->request('POST', '/info-salle/E501', [
            'action' => 'desinstaller'
        ]);

        // Vérifier la redirection
        $this->assertResponseRedirects('/info-salle/E501');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert.alert-error');
        $this->assertSelectorTextContains('.alert.alert-error', 'Une demande de désinstallation est déjà en cours');

        // Vérifier qu'il n'y a toujours qu'une seule demande
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $salleRefresh = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => 'E501']);
        $demandes = $em->getRepository(Demande::class)->findBy(['salle' => $salleRefresh]);
        
        $this->assertCount(1, $demandes, 'Une seule demande de désinstallation doit exister');
    }

    /**
     * Test qu'on PEUT avoir une demande d'installation ET une demande de désinstallation simultanées
     */
    public function testInstallationEtDesinstallationSimultanees(): void
    {
        // Créer deux salles
        $salle1 = $this->createSalle('F101');
        $salle2 = $this->createSalle('F102');
        
        // SA1 actif dans salle2 (pour désinstallation)
        $sa1 = $this->createSa('Actif', 'fonctionnel');
        $sa1->setSalle($salle2);
        
        // SA2 inactif disponible (pour installation dans salle1)
        $sa2 = $this->createSa('Inactif', 'fonctionnel');
        
        $this->entityManager->flush();

        // Créer une demande de désinstallation pour salle2
        $demandeDesinstall = $this->createDemande($salle2, $sa1, 'désinstallation', 'En cours');

        // Clear
        $this->entityManager->clear();

        // Créer une demande d'installation pour salle1
        $this->client->request('POST', '/info-salle/F101', [
            'action' => 'installer'
        ]);

        // Vérifier le succès
        $this->assertResponseRedirects('/info-salle/F101');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert.alert-success');

        // Vérifier qu'il y a bien 2 demandes en cours
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $demandesEnCours = $em->getRepository(Demande::class)->findBy(['statut' => 'En cours']);
        
        $this->assertCount(2, $demandesEnCours, 'Deux demandes doivent coexister');
        
        // Vérifier les types
        $types = array_map(fn($d) => $d->getTypeDemande(), $demandesEnCours);
        $this->assertContains('installation', $types);
        $this->assertContains('désinstallation', $types);
    }

    /**
     * Test l'annulation d'une demande en attente (sans SA assigné)
     */
    public function testAnnulerDemandeEnAttente(): void
    {
        // Créer deux salles
        $salle1 = $this->createSalle('G101');
        $salle2 = $this->createSalle('G102');
        
        // Un SA actif en désinstallation
        $sa = $this->createSa('Actif', 'fonctionnel');
        $sa->setSalle($salle2);
        $this->entityManager->flush();
        
        // Demande de désinstallation
        $demandeDesinstall = $this->createDemande($salle2, $sa, 'désinstallation', 'En cours');
        
        // Demande d'installation EN ATTENTE (sans SA)
        $demandeInstall = $this->createDemande($salle1, null, 'installation', 'En cours');
        
        $this->entityManager->clear();

        // Annuler la demande en attente
        $this->client->request('POST', '/info-salle/G101', [
            'action' => 'annuler'
        ]);

        // Vérifier succès
        $this->assertResponseRedirects('/info-salle/G101');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert.alert-success');
        $this->assertSelectorTextContains('.alert.alert-success', 'Demande annulée');

        // Vérifier que la demande a été supprimée
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $salleRefresh = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => 'G101']);
        $demandes = $em->getRepository(Demande::class)->findBy(['salle' => $salleRefresh]);
        
        $this->assertCount(0, $demandes, 'La demande doit être supprimée');
    }

    /**
     * Test l'attribution automatique d'un SA quand une désinstallation est validée
     */
    public function testAttributionAutomatiqueSa(): void
    {
        // Créer deux salles et un SA
        $salle1 = $this->createSalle('H101');
        $salle2 = $this->createSalle('H102');
        $sa = $this->createSa('Actif', 'fonctionnel');
        $sa->setSalle($salle2);
        $this->entityManager->flush();

        // Créer une demande de désinstallation en cours pour salle2
        $demandeDesinstallation = $this->createDemande($salle2, $sa, 'désinstallation', 'En cours');

        // Créer une demande d'installation en attente pour salle1 (sans SA)
        $demandeInstallation = $this->createDemande($salle1, null, 'installation', 'En cours');

        // Valider la désinstallation via ConsultationDemandesController
        // Simuler la validation : le SA devrait être automatiquement attribué à la demande en attente
        $this->client->request('POST', '/consultation-demandes/archiver/' . $demandeDesinstallation->getId());

        // Vérifier que la demande d'installation a reçu le SA
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $demandeInstallationRefresh = $em->getRepository(Demande::class)->find($demandeInstallation->getId());
        
        $this->assertNotNull($demandeInstallationRefresh->getSystemeAcquisition(), 'Le SA devrait être attribué automatiquement');
        $this->assertEquals($sa->getId(), $demandeInstallationRefresh->getSystemeAcquisition()->getId());
        $this->assertEquals('En cours', $demandeInstallationRefresh->getStatut(), 'Le statut de la demande reste En cours');
        
        // Vérifier que le SA est en statut "En test"
        $saRefresh = $em->getRepository(\App\Entity\SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('En test', $saRefresh->getStatut(), 'Le SA devrait être En test');
    }

    /**
     * Test que l'attribution automatique respecte l'ordre chronologique des demandes
     */
    public function testAttributionOrdreChronologique(): void
    {
        // Créer trois salles et un SA
        $salle1 = $this->createSalle('I101');
        $salle2 = $this->createSalle('I102');
        $salle3 = $this->createSalle('I103');
        $sa = $this->createSa('Actif', 'fonctionnel');
        $sa->setSalle($salle3);
        $this->entityManager->flush();

        // Créer trois demandes d'installation en attente dans un ordre précis
        $demande1 = $this->createDemande($salle1, null, 'installation', 'En cours');
        sleep(1); // Assurer un ordre chronologique différent
        $demande2 = $this->createDemande($salle2, null, 'installation', 'En cours');

        // Créer une demande de désinstallation
        $demandeDesinstallation = $this->createDemande($salle3, $sa, 'désinstallation', 'En cours');

        // Valider la désinstallation
        $this->client->request('POST', '/consultation-demandes/archiver/' . $demandeDesinstallation->getId());

        // Vérifier que c'est la PREMIÈRE demande (demande1) qui reçoit le SA
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $demande1Refresh = $em->getRepository(Demande::class)->find($demande1->getId());
        $demande2Refresh = $em->getRepository(Demande::class)->find($demande2->getId());
        
        $this->assertNotNull($demande1Refresh->getSystemeAcquisition(), 'La première demande doit recevoir le SA');
        $this->assertNull($demande2Refresh->getSystemeAcquisition(), 'La deuxième demande reste en attente');
        $this->assertEquals($sa->getId(), $demande1Refresh->getSystemeAcquisition()->getId());
    }

    /**
     * Test scénario complet : installation → test → validation → actif
     */
    public function testScenarioCompletInstallation(): void
    {
        $salle = $this->createSalle('J101');
        $sa = $this->createSa('Inactif', 'fonctionnel');

        // Créer demande d'installation
        $this->client->request('POST', '/info-salle/J101', ['action' => 'installer']);
        
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $demande = $em->getRepository(Demande::class)->findOneBy(['salle' => $salle]);
        
        $this->assertNotNull($demande);
        $this->assertEquals('En cours', $demande->getStatut());
        
        $saRefresh = $em->getRepository(\App\Entity\SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('En test', $saRefresh->getStatut());
        
        // Archiver la demande
        $this->client->request('POST', '/consultation-demandes/archiver/' . $demande->getId());
        
        $em->clear();
        $saFinal = $em->getRepository(\App\Entity\SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('Actif', $saFinal->getStatut());
    }

    /**
     * Test désinstallation complète sans attribution
     */
    public function testDesinstallationSansAttente(): void
    {
        $salle = $this->createSalle('K101');
        $sa = $this->createSa('Actif', 'fonctionnel');
        $sa->setSalle($salle);
        $salle->addSystemeAcquisition($sa);
        $this->entityManager->flush();

        // Créer demande de désinstallation
        $this->client->request('POST', '/info-salle/K101', ['action' => 'desinstaller']);
        
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $demande = $em->getRepository(Demande::class)->findOneBy(['salle' => $salle, 'typeDemande' => 'désinstallation']);
        
        $this->assertNotNull($demande);
        
        // Archiver la demande
        $this->client->request('POST', '/consultation-demandes/archiver/' . $demande->getId());
        
        $em->clear();
        $saFinal = $em->getRepository(\App\Entity\SystemeAcquisition::class)->find($sa->getId());
        $this->assertEquals('Inactif', $saFinal->getStatut());
        $this->assertNull($saFinal->getSalle());
    }

    /**
     * Test que la demande avec SA null est bien gérée
     */
    public function testDemandeSaNullable(): void
    {
        $salle = $this->createSalle('L101');
        $demande = $this->createDemande($salle, null, 'installation', 'En cours');
        
        $this->assertNull($demande->getSystemeAcquisition());
        $this->assertEquals('En cours', $demande->getStatut());
    }

    /**
     * Test que la demande avec SA assigné fonctionne
     */
    public function testDemandeSaAssigne(): void
    {
        $salle = $this->createSalle('M101');
        $sa = $this->createSa('Inactif', 'fonctionnel');
        $demande = $this->createDemande($salle, $sa, 'installation', 'En cours');
        
        $this->assertNotNull($demande->getSystemeAcquisition());
        $this->assertEquals($sa->getId(), $demande->getSystemeAcquisition()->getId());
    }

    /**
     * Test scénario file d'attente multiple
     */
    public function testScenarioFileAttente(): void
    {
        // 3 salles veulent un SA, aucun disponible
        $s1 = $this->createSalle('N101');
        $s2 = $this->createSalle('N102');
        $s3 = $this->createSalle('N103');
        $s4 = $this->createSalle('N104');
        
        $sa = $this->createSa('Actif', 'fonctionnel');
        $sa->setSalle($s4);
        $this->entityManager->flush();

        // Créer 3 demandes en attente
        $d1 = $this->createDemande($s1, null, 'installation', 'En cours');
        sleep(1);
        $d2 = $this->createDemande($s2, null, 'installation', 'En cours');
        sleep(1);
        $d3 = $this->createDemande($s3, null, 'installation', 'En cours');

        // Désinstaller le SA
        $dDes = $this->createDemande($s4, $sa, 'désinstallation', 'En cours');
        $this->client->request('POST', '/consultation-demandes/archiver/' . $dDes->getId());

        // Vérifier que seule la première demande reçoit le SA
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $d1r = $em->getRepository(Demande::class)->find($d1->getId());
        $d2r = $em->getRepository(Demande::class)->find($d2->getId());
        $d3r = $em->getRepository(Demande::class)->find($d3->getId());
        
        $this->assertNotNull($d1r->getSystemeAcquisition());
        $this->assertNull($d2r->getSystemeAcquisition());
        $this->assertNull($d3r->getSystemeAcquisition());
    }
}
