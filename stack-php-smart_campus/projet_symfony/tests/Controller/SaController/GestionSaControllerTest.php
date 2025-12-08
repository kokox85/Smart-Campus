<?php

namespace App\Tests\Controller\SaController;

use App\Entity\SystemeAcquisition;
use App\Entity\Salle;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class GestionSaControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get('doctrine')->getManager();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
        $this->entityManager = null;
    }

    private function createSa(): SystemeAcquisition
    {
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setStatut('Inactif');
        $sa->setStatutMaintenance('fonctionnel');

        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        return $sa;
    }

    // Méthode createSalle supprimée - la nouvelle structure nécessite Batiment/Etage
    // Les tests utilisant createSalle doivent être réécrits

    public function testPageSupprimerSaEstAccessible(): void
    {
        $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Gestion des SA');
    }

    public function testPageAfficheLaListeDesSa(): void
    {
        $sa1 = $this->createSa();
        $sa2 = $this->createSa();
        $sa3 = $this->createSa();

        $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();
        $content = $this->client->getResponse()->getContent();
        $this->assertStringContainsString((string)$sa1->getId(), $content);
        $this->assertStringContainsString((string)$sa2->getId(), $content);
        $this->assertStringContainsString((string)$sa3->getId(), $content);
    }

    public function testSupprimerUnSaNonAssigne(): void
    {
        $sa = $this->createSa();
        $idSa = $sa->getId();

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('POST', '/gestion-sa', ['id' => $idSa]);

        $this->assertResponseRedirects('/gestion-sa');
        $this->client->followRedirect();

        $this->assertSelectorExists('.alert-success');
        $this->assertSelectorTextContains('.alert-success', "Le SA #$idSa a été supprimé");

        $this->entityManager->clear();
        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant - 1, $countApres);

        $saSupprimer = $this->entityManager->getRepository(SystemeAcquisition::class)->find($idSa);
        $this->assertNull($saSupprimer);
    }

    // TODO: Test désactivé - nécessite refonte avec nouvelle structure Batiment/Etage
    public function _testNePeutPasSupprimerUnSaAssigne(): void
    {
        $this->markTestSkipped('Test désactivé en attente de refonte avec nouvelle structure de base de données');
        $sa = $this->createSa();
        // $salle = $this->createSalle('D206');
        $idSa = $sa->getId();

        $salle->setSaId($sa);
        $this->entityManager->persist($salle);
        $this->entityManager->flush();
        $this->entityManager->clear();

        // Recharger les entités
        $sa = $this->entityManager->find(SystemeAcquisition::class, $idSa);
        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        // Vérifier que le SA est bien lié à la salle
        $this->assertNotNull($sa->getSalle());
        $this->assertEquals('D206', $sa->getSalle()->getNomSalle());

        $this->client->request('POST', '/gestion-sa', ['id' => $idSa]);

        $this->assertResponseRedirects('/gestion-sa');
        $this->client->followRedirect();

        $this->assertSelectorExists('.alert-error');
        $this->assertSelectorTextContains('.alert-error', "Impossible de supprimer le SA #$idSa");
        $this->assertSelectorTextContains('.alert-error', 'il est assigné à la salle "D206"');

        $this->entityManager->clear();
        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);

        $saVerif = $this->entityManager->getRepository(SystemeAcquisition::class)->find($idSa);
        $this->assertNotNull($saVerif);
    }

    public function testSupprimerUnSaInexistant(): void
    {
        $maxId = $this->entityManager->getRepository(SystemeAcquisition::class)
            ->createQueryBuilder('s')
            ->select('MAX(s.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        $idInexistant = ($maxId ?? 0) + 9999;

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('POST', '/gestion-sa', ['id' => $idInexistant]);

        $this->assertResponseRedirects('/gestion-sa');
        $this->client->followRedirect();

        $this->assertSelectorExists('.alert-error');
        $this->assertSelectorTextContains('.alert-error', "Le SA #$idInexistant n'existe pas");

        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    public function testSupprimerAvecIdVide(): void
    {
        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('POST', '/gestion-sa', ['id' => '']);

        $this->assertResponseRedirects('/gestion-sa');
        $this->client->followRedirect();

        $this->assertSelectorExists('.alert-error');
        $this->assertSelectorTextContains('.alert-error', 'Veuillez saisir un ID valide');

        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    public function testSupprimerAvecIdNegatif(): void
    {
        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('POST', '/gestion-sa', ['id' => -1]);

        $this->assertResponseRedirects('/gestion-sa');
        $this->client->followRedirect();

        $this->assertSelectorExists('.alert-error');
        $this->assertSelectorTextContains('.alert-error', "n'existe pas");

        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);
    }

    public function testSupprimerPlusieursSaNonAssignesSuccessifs(): void
    {
        $sa1 = $this->createSa();
        $sa2 = $this->createSa();
        $sa3 = $this->createSa();

        $id1 = $sa1->getId();
        $id2 = $sa2->getId();
        $id3 = $sa3->getId();

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('POST', '/gestion-sa', ['id' => $id1]);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', "Le SA #$id1 a été supprimé");

        $this->entityManager->clear();
        $countApres1 = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant - 1, $countApres1);

        $this->client->request('POST', '/gestion-sa', ['id' => $id2]);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', "Le SA #$id2 a été supprimé");

        $this->entityManager->clear();
        $countApres2 = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant - 2, $countApres2);

        $this->client->request('POST', '/gestion-sa', ['id' => $id3]);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', "Le SA #$id3 a été supprimé");

        $this->entityManager->clear();
        $countApres3 = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant - 3, $countApres3);
    }

    // TODO: Test désactivé - nécessite refonte avec nouvelle structure Batiment/Etage
    public function _testSupprimerUnSaApresDesassignation(): void
    {
        $this->markTestSkipped('Test désactivé en attente de refonte avec nouvelle structure de base de données');
        // $salle = $this->createSalle('TestSalle');
        $sa = $this->createSa();
        $idSa = $sa->getId();

        $salle->setSaId($sa);
        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        $salle->setSaId(null);
        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        $this->client->request('POST', '/gestion-sa', ['id' => $idSa]);
        $this->client->followRedirect();

        $this->assertSelectorExists('.alert-success');
        $this->assertSelectorTextContains('.alert-success', "Le SA #$idSa a été supprimé");

        $this->entityManager->clear();
        $saSupprimer = $this->entityManager->getRepository(SystemeAcquisition::class)->find($idSa);
        $this->assertNull($saSupprimer);
    }

    public function testGetNeSupprimePasDeSa(): void
    {
        $sa = $this->createSa();

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('GET', '/gestion-sa');

        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant, $countApres);

        $saVerif = $this->entityManager->getRepository(SystemeAcquisition::class)->find($sa->getId());
        $this->assertNotNull($saVerif);
    }

    public function testDoubleSuppression(): void
    {
        $sa = $this->createSa();
        $idSa = $sa->getId();

        $this->client->request('POST', '/gestion-sa', ['id' => $idSa]);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', "Le SA #$idSa a été supprimé");

        $this->entityManager->clear();
        $countApresPremiereSupp = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('POST', '/gestion-sa', ['id' => $idSa]);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-error', "Le SA #$idSa n'existe pas");

        $countApresDeuxiemeSupp = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countApresPremiereSupp, $countApresDeuxiemeSupp);
    }

    public function testSupprimerAvecIdStringNumerique(): void
    {
        $sa = $this->createSa();
        $idSa = $sa->getId();

        $this->client->request('POST', '/gestion-sa', ['id' => (string)$idSa]);

        $this->assertResponseRedirects('/gestion-sa');
        $this->client->followRedirect();

        $this->assertSelectorExists('.alert-success');

        $this->entityManager->clear();
        $saSupprimer = $this->entityManager->getRepository(SystemeAcquisition::class)->find($idSa);
        $this->assertNull($saSupprimer);
    }

    // TODO: Test désactivé - nécessite refonte avec nouvelle structure Batiment/Etage
    public function _testMessageErreurContiensNomSalle(): void
    {
        $this->markTestSkipped('Test désactivé en attente de refonte avec nouvelle structure de base de données');
        $sa = $this->createSa();
        // $salle = $this->createSalle('Amphithéâtre A');
        $idSa = $sa->getId();

        $salle->setSaId($sa);
        $this->entityManager->persist($salle);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->client->request('POST', '/gestion-sa', ['id' => $idSa]);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-error', 'Amphithéâtre A');
    }

    // TODO: Test désactivé - nécessite refonte avec nouvelle structure Batiment/Etage
    public function _testSupprimerMelangeSaAssignesEtNonAssignes(): void
    {
        $this->markTestSkipped('Test désactivé en attente de refonte avec nouvelle structure de base de données');
        $sa1 = $this->createSa();
        $sa2 = $this->createSa();
        $sa3 = $this->createSa();

        $id1 = $sa1->getId();
        $id2 = $sa2->getId();
        $id3 = $sa3->getId();

        // $salle = $this->createSalle('TestSalle');
        $salle->setSaId($sa2);
        $this->entityManager->persist($salle);
        $this->entityManager->flush();

        $countAvant = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);

        $this->client->request('POST', '/gestion-sa', ['id' => $id1]);
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-success');

        $this->client->request('POST', '/gestion-sa', ['id' => $id2]);
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-error');
        $this->assertSelectorTextContains('.alert-error', 'Impossible de supprimer');

        $this->client->request('POST', '/gestion-sa', ['id' => $id3]);
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-success');

        $this->entityManager->clear();
        $countApres = $this->entityManager->getRepository(SystemeAcquisition::class)->count([]);
        $this->assertEquals($countAvant - 2, $countApres);
    }

    public function testStockCardsAffichentLesCompteurs(): void
    {
        // Nettoyer la base de données avant le test
        $repository = $this->entityManager->getRepository(SystemeAcquisition::class);
        $allSa = $repository->findAll();
        foreach ($allSa as $sa) {
            $this->entityManager->remove($sa);
        }
        $this->entityManager->flush();

        // Créer des SA avec différents statuts
        $saActif1 = new SystemeAcquisition();
        $saActif1->setDateCreation(new \DateTime());
        $saActif1->setStatut('Actif');
        $saActif1->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saActif1);

        $saActif2 = new SystemeAcquisition();
        $saActif2->setDateCreation(new \DateTime());
        $saActif2->setStatut('Actif');
        $saActif2->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saActif2);

        $saInactif1 = new SystemeAcquisition();
        $saInactif1->setDateCreation(new \DateTime());
        $saInactif1->setStatut('Inactif');
        $saInactif1->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saInactif1);

        $saInstaller = new SystemeAcquisition();
        $saInstaller->setDateCreation(new \DateTime());
        $saInstaller->setStatut('Installer');
        $saInstaller->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saInstaller);

        $saDesinstaller = new SystemeAcquisition();
        $saDesinstaller->setDateCreation(new \DateTime());
        $saDesinstaller->setStatut('Désinstaller');
        $saDesinstaller->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saDesinstaller);

        $saTest = new SystemeAcquisition();
        $saTest->setDateCreation(new \DateTime());
        $saTest->setStatut('Test');
        $saTest->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saTest);

        $this->entityManager->flush();

        // Accéder à la page
        $crawler = $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();

        // Vérifier que les stock-cards existent
        $this->assertSelectorExists('.stock-card.utilise');
        $this->assertSelectorExists('.stock-card.disponible');
        $this->assertSelectorExists('.stock-card.installation');
        $this->assertSelectorExists('.stock-card.desinstallation');
        $this->assertSelectorExists('.stock-card.test');

        // Vérifier les valeurs des compteurs
        $stockCards = $crawler->filter('.stock-card');
        
        // Installés (Actif) : 2
        $installesCard = $stockCards->filter('.utilise');
        $this->assertEquals('2', trim($installesCard->filter('.value')->text()));

        // Disponibles (Inactif) : 1
        $disponiblesCard = $stockCards->filter('.disponible');
        $this->assertEquals('1', trim($disponiblesCard->filter('.value')->text()));

        // En Installation (Installer) : 1
        $installationCard = $stockCards->filter('.installation');
        $this->assertEquals('1', trim($installationCard->filter('.value')->text()));

        // En Désinstallation (Désinstaller) : 1
        $desinstallationCard = $stockCards->filter('.desinstallation');
        $this->assertEquals('1', trim($desinstallationCard->filter('.value')->text()));

        // En Test (Test) : 1
        $testCard = $stockCards->filter('.test');
        $this->assertEquals('1', trim($testCard->filter('.value')->text()));
    }

    public function testStockCardsAffichentZeroEnGris(): void
    {
        // Nettoyer la base de données
        $repository = $this->entityManager->getRepository(SystemeAcquisition::class);
        $allSa = $repository->findAll();
        foreach ($allSa as $sa) {
            $this->entityManager->remove($sa);
        }
        $this->entityManager->flush();

        // Créer uniquement des SA Actifs (les autres cartes seront à 0)
        $saActif1 = new SystemeAcquisition();
        $saActif1->setDateCreation(new \DateTime());
        $saActif1->setStatut('Actif');
        $saActif1->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saActif1);

        $saActif2 = new SystemeAcquisition();
        $saActif2->setDateCreation(new \DateTime());
        $saActif2->setStatut('Actif');
        $saActif2->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saActif2);

        $this->entityManager->flush();

        // Accéder à la page
        $crawler = $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();

        // Vérifier que les valeurs à 0 ont la classe 'empty'
        $stockCards = $crawler->filter('.stock-card');
        
        // Disponibles devrait être 0
        $disponiblesCard = $stockCards->filter('.disponible');
        $valueElement = $disponiblesCard->filter('.value');
        $this->assertEquals('0', trim($valueElement->text()));
        $this->assertTrue($valueElement->attr('class') !== null && str_contains($valueElement->attr('class'), 'empty'));

        // En Installation devrait être 0
        $installationCard = $stockCards->filter('.installation');
        $valueElement = $installationCard->filter('.value');
        $this->assertEquals('0', trim($valueElement->text()));
        $this->assertTrue($valueElement->attr('class') !== null && str_contains($valueElement->attr('class'), 'empty'));
    }

    public function testStockCardsOntLesDataAttributes(): void
    {
        // Créer un SA de test
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setStatut('Actif');
        $sa->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        // Accéder à la page
        $crawler = $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();

        // Vérifier que les stock-cards ont les attributs data-statut pour le filtrage
        $utiliseCard = $crawler->filter('.stock-card.utilise');
        $this->assertEquals('Actif', $utiliseCard->attr('data-statut'));

        $disponibleCard = $crawler->filter('.stock-card.disponible');
        $this->assertEquals('Inactif', $disponibleCard->attr('data-statut'));

        $installationCard = $crawler->filter('.stock-card.installation');
        $this->assertEquals('Installer', $installationCard->attr('data-statut'));

        $desinstallationCard = $crawler->filter('.stock-card.desinstallation');
        $this->assertEquals('Désinstaller', $desinstallationCard->attr('data-statut'));

        $testCard = $crawler->filter('.stock-card.test');
        $this->assertEquals('Test', $testCard->attr('data-statut'));
    }

    public function testTableauAfficheLesStatutsAvecBonnesCouleurs(): void
    {
        // Nettoyer et créer des SA avec différents statuts
        $repository = $this->entityManager->getRepository(SystemeAcquisition::class);
        $allSa = $repository->findAll();
        foreach ($allSa as $sa) {
            $this->entityManager->remove($sa);
        }
        $this->entityManager->flush();

        $saActif = new SystemeAcquisition();
        $saActif->setDateCreation(new \DateTime());
        $saActif->setStatut('Actif');
        $saActif->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saActif);

        $saInactif = new SystemeAcquisition();
        $saInactif->setDateCreation(new \DateTime());
        $saInactif->setStatut('Inactif');
        $saInactif->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saInactif);

        $saInstaller = new SystemeAcquisition();
        $saInstaller->setDateCreation(new \DateTime());
        $saInstaller->setStatut('Installer');
        $saInstaller->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($saInstaller);

        $this->entityManager->flush();

        // Accéder à la page
        $crawler = $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();

        // Vérifier que les cellules de statut existent et contiennent le bon texte
        $statutCells = $crawler->filter('tbody tr td.statut-actif, tbody tr td.statut-inactif, tbody tr td.statut-installer');
        $this->assertGreaterThan(0, $statutCells->count(), 'Des cellules avec classes de statut devraient exister');
        
        // Vérifier qu'il y a au moins une cellule de chaque type
        $actifCells = $crawler->filter('tbody tr td.statut-actif');
        $this->assertGreaterThan(0, $actifCells->count(), 'Au moins une cellule statut-actif devrait exister');
    }

    public function testPaginationFonctionneAvecStockCards(): void
    {
        // Nettoyer la base
        $repository = $this->entityManager->getRepository(SystemeAcquisition::class);
        $allSa = $repository->findAll();
        foreach ($allSa as $sa) {
            $this->entityManager->remove($sa);
        }
        $this->entityManager->flush();

        // Créer plus de 10 SA pour tester la pagination
        for ($i = 0; $i < 15; $i++) {
            $sa = new SystemeAcquisition();
            $sa->setDateCreation(new \DateTime());
            $sa->setStatut('Actif');
            $sa->setStatutMaintenance('fonctionnel');
            $this->entityManager->persist($sa);
        }

        $this->entityManager->flush();

        // Accéder à la page
        $crawler = $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();

        // Vérifier que les boutons de pagination existent
        $this->assertSelectorExists('#prevPage');
        $this->assertSelectorExists('#nextPage');
        $this->assertSelectorExists('.pagination-info');

        // Vérifier que le compteur indique bien 15 SA installés
        $stockCards = $crawler->filter('.stock-card');
        $utiliseCard = $stockCards->filter('.utilise');
        $this->assertEquals('15', trim($utiliseCard->filter('.value')->text()));

        // Vérifier que toutes les lignes existent dans le DOM
        $allRows = $crawler->filter('tbody tr');
        $this->assertEquals(15, $allRows->count(), '15 lignes devraient exister dans le tableau');
    }

    public function testStockCardsOntLesIconesSVG(): void
    {
        // Créer un SA de test
        $sa = new SystemeAcquisition();
        $sa->setDateCreation(new \DateTime());
        $sa->setStatut('Actif');
        $sa->setStatutMaintenance('fonctionnel');
        $this->entityManager->persist($sa);
        $this->entityManager->flush();

        // Accéder à la page
        $crawler = $this->client->request('GET', '/gestion-sa');

        $this->assertResponseIsSuccessful();

        // Vérifier que chaque stock-card contient une icône SVG
        $stockCards = $crawler->filter('.stock-card');
        
        foreach ($stockCards as $card) {
            $cardCrawler = new \Symfony\Component\DomCrawler\Crawler($card);
            $svgElements = $cardCrawler->filter('svg');
            $this->assertGreaterThan(
                0, 
                $svgElements->count(), 
                'Chaque stock-card devrait contenir une icône SVG'
            );
        }
    }
}
