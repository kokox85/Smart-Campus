<?php

namespace App\Tests\Service\Salle;

use App\Entity\Demande;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Repository\DemandeRepository;
use App\Repository\DonneesRepository;
use App\Repository\SalleRepository;
use App\Repository\SystemeAcquisitionRepository;
use App\Service\Salle\InfoSalleService;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour InfoSalleService
 */
class InfoSalleServiceTest extends TestCase
{
    private InfoSalleService $service;
    private EntityManagerInterface $entityManager;
    private SalleRepository $salleRepository;
    private SystemeAcquisitionRepository $saRepository;
    private DemandeRepository $demandeRepository;
    private DonneesRepository $donneesRepository;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->salleRepository = $this->createMock(SalleRepository::class);
        $this->saRepository = $this->createMock(SystemeAcquisitionRepository::class);
        $this->demandeRepository = $this->createMock(DemandeRepository::class);
        $this->donneesRepository = $this->createMock(DonneesRepository::class);
        
        $this->service = new InfoSalleService(
            $this->entityManager,
            $this->salleRepository,
            $this->saRepository,
            $this->demandeRepository,
            $this->donneesRepository
        );
    }

    // =============================================
    // Tests pour getSalleByNom
    // =============================================

    /**
     * Test : getSalleByNom retourne la salle si elle existe
     */
    public function testGetSalleByNomReturnsSalle(): void
    {
        $salle = $this->createMock(Salle::class);
        
        $this->salleRepository->expects($this->once())
            ->method('findOneBy')
            ->with(['nomSalle' => 'A101'])
            ->willReturn($salle);

        $result = $this->service->getSalleByNom('A101');

        $this->assertSame($salle, $result);
    }

    /**
     * Test : getSalleByNom retourne null si la salle n'existe pas
     */
    public function testGetSalleByNomReturnsNullIfNotFound(): void
    {
        $this->salleRepository->method('findOneBy')->willReturn(null);

        $result = $this->service->getSalleByNom('SalleInexistante');

        $this->assertNull($result);
    }

    // =============================================
    // Tests pour prepareInfoSalleData
    // =============================================

    /**
     * Test : prepareInfoSalleData retourne toutes les clés attendues
     */
    public function testPrepareInfoSalleDataReturnsExpectedKeys(): void
    {
        $salle = $this->createMockSalle();
        
        $this->demandeRepository->method('findBy')->willReturn([]);
        $this->saRepository->method('count')->willReturn(5);
        $this->demandeRepository->method('countDemandesEnCoursByType')->willReturn(2);

        $data = $this->service->prepareInfoSalleData($salle);

        $this->assertArrayHasKey('controller_name', $data);
        $this->assertArrayHasKey('salle', $data);
        $this->assertArrayHasKey('demandeEnCours', $data);
        $this->assertArrayHasKey('demandeInstallationEnCours', $data);
        $this->assertArrayHasKey('demandeDesinstallationEnCours', $data);
        $this->assertArrayHasKey('saInstalle', $data);
        $this->assertArrayHasKey('hasAnySA', $data);
        $this->assertArrayHasKey('nbSaDisponibles', $data);
        $this->assertArrayHasKey('nbSaBientotDisponibles', $data);
    }

    /**
     * Test : prepareInfoSalleData détecte une demande d'installation en cours
     */
    public function testPrepareInfoSalleDataDetectsInstallationDemande(): void
    {
        $salle = $this->createMockSalle();
        
        $demande = $this->createMock(Demande::class);
        $demande->method('getStatut')->willReturn('En cours');
        $demande->method('getTypeDemande')->willReturn('installation');
        
        $this->demandeRepository->method('findBy')->willReturn([$demande]);
        $this->saRepository->method('count')->willReturn(5);
        $this->demandeRepository->method('countDemandesEnCoursByType')->willReturn(0);

        $data = $this->service->prepareInfoSalleData($salle);

        $this->assertSame($demande, $data['demandeInstallationEnCours']);
        $this->assertNull($data['demandeDesinstallationEnCours']);
    }

    /**
     * Test : prepareInfoSalleData détecte une demande de désinstallation en cours
     */
    public function testPrepareInfoSalleDataDetectsDesinstallationDemande(): void
    {
        $salle = $this->createMockSalle();
        
        $demande = $this->createMock(Demande::class);
        $demande->method('getStatut')->willReturn('En cours');
        $demande->method('getTypeDemande')->willReturn('désinstallation');
        
        $this->demandeRepository->method('findBy')->willReturn([$demande]);
        $this->saRepository->method('count')->willReturn(5);
        $this->demandeRepository->method('countDemandesEnCoursByType')->willReturn(0);

        $data = $this->service->prepareInfoSalleData($salle);

        $this->assertNull($data['demandeInstallationEnCours']);
        $this->assertSame($demande, $data['demandeDesinstallationEnCours']);
    }

    /**
     * Test : prepareInfoSalleData détecte un SA installé
     */
    public function testPrepareInfoSalleDataDetectsInstalledSa(): void
    {
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->method('getEtat')->willReturn('installé-opérationnel');
        
        $salle = $this->createMockSalle([$sa]);
        
        $this->demandeRepository->method('findBy')->willReturn([]);
        $this->saRepository->method('count')->willReturn(5);
        $this->demandeRepository->method('countDemandesEnCoursByType')->willReturn(0);

        $data = $this->service->prepareInfoSalleData($salle);

        $this->assertSame($sa, $data['saInstalle']);
        $this->assertTrue($data['hasAnySA']);
    }

    /**
     * Test : prepareInfoSalleData détecte SA en état installé-hs
     */
    public function testPrepareInfoSalleDataDetectsInstalledHsSa(): void
    {
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->method('getEtat')->willReturn('installé-hs');
        
        $salle = $this->createMockSalle([$sa]);
        
        $this->demandeRepository->method('findBy')->willReturn([]);
        $this->saRepository->method('count')->willReturn(5);
        $this->demandeRepository->method('countDemandesEnCoursByType')->willReturn(0);

        $data = $this->service->prepareInfoSalleData($salle);

        $this->assertSame($sa, $data['saInstalle']);
    }

    /**
     * Test : prepareInfoSalleData compte les SA disponibles
     */
    public function testPrepareInfoSalleDataCountsAvailableSa(): void
    {
        $salle = $this->createMockSalle();
        
        $this->demandeRepository->method('findBy')->willReturn([]);
        $this->saRepository->expects($this->once())
            ->method('count')
            ->with(['etat' => 'stock-disponible'])
            ->willReturn(10);
        $this->demandeRepository->method('countDemandesEnCoursByType')->willReturn(0);

        $data = $this->service->prepareInfoSalleData($salle);

        $this->assertEquals(10, $data['nbSaDisponibles']);
    }

    /**
     * Test : prepareInfoSalleData compte les SA bientôt disponibles
     */
    public function testPrepareInfoSalleDataCountsSoonAvailableSa(): void
    {
        $salle = $this->createMockSalle();
        
        $this->demandeRepository->method('findBy')->willReturn([]);
        $this->saRepository->method('count')->willReturn(5);
        $this->demandeRepository->expects($this->once())
            ->method('countDemandesEnCoursByType')
            ->with('désinstallation')
            ->willReturn(3);

        $data = $this->service->prepareInfoSalleData($salle);

        $this->assertEquals(3, $data['nbSaBientotDisponibles']);
    }

    // =============================================
    // Tests pour deleteSalle
    // =============================================

    /**
     * Test : deleteSalle échoue si demande en cours
     */
    public function testDeleteSalleFailsWithDemandeEnCours(): void
    {
        $salle = $this->createMockSalle();
        
        $demande = $this->createMock(Demande::class);
        $demande->method('getStatut')->willReturn('En cours');
        $demande->method('getTypeDemande')->willReturn('installation');
        
        $this->demandeRepository->method('findBy')->willReturn([$demande]);
        $this->entityManager->expects($this->never())->method('remove');

        $result = $this->service->deleteSalle($salle);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('demande est en cours', $result['message']);
    }

    /**
     * Test : deleteSalle échoue si SA installé
     */
    public function testDeleteSalleFailsWithInstalledSa(): void
    {
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->method('getEtat')->willReturn('installé-opérationnel');
        
        $salle = $this->createMockSalle([$sa]);
        
        $saRepository = $this->createMock(EntityRepository::class);
        $saRepository->method('findBy')->willReturn([$sa]);
        
        $this->entityManager->method('getRepository')
            ->with(SystemeAcquisition::class)
            ->willReturn($saRepository);
        
        $this->demandeRepository->method('findBy')->willReturn([]);
        $this->entityManager->expects($this->never())->method('remove');

        $result = $this->service->deleteSalle($salle);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('système d\'acquisition est installé', $result['message']);
    }

    /**
     * Test : deleteSalle réussit sans demande ni SA installé
     */
    public function testDeleteSalleSuccessWithNoDemandesOrInstalledSa(): void
    {
        $salle = $this->createMockSalle();
        
        $saRepository = $this->createMock(EntityRepository::class);
        $saRepository->method('findBy')->willReturn([]);
        
        $this->entityManager->method('getRepository')
            ->with(SystemeAcquisition::class)
            ->willReturn($saRepository);
        
        $this->demandeRepository->method('findBy')->willReturn([]);
        $this->donneesRepository->method('findBy')->willReturn([]);
        
        $this->entityManager->expects($this->once())->method('remove')->with($salle);
        $this->entityManager->expects($this->atLeast(2))->method('flush');

        $result = $this->service->deleteSalle($salle);

        $this->assertTrue($result['success']);
        $this->assertEquals('app_gestion_salle', $result['redirect']);
    }

    // =============================================
    // Helper Methods
    // =============================================

    private function createMockSalle(array $systemesAcquisition = []): Salle
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getSystemesAcquisition')
            ->willReturn(new ArrayCollection($systemesAcquisition));
        return $salle;
    }
}
