<?php

namespace App\Tests\Service\Demande;

use App\Entity\Demande;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Repository\DemandeRepository;
use App\Service\Demande\ConsultationDemandesService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour ConsultationDemandesService
 */
class ConsultationDemandesServiceTest extends TestCase
{
    private ConsultationDemandesService $service;
    private EntityManagerInterface $entityManager;
    private DemandeRepository $demandeRepository;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->demandeRepository = $this->createMock(DemandeRepository::class);
        
        $this->service = new ConsultationDemandesService(
            $this->entityManager,
            $this->demandeRepository
        );
    }

    // =============================================
    // Tests pour prepareConsultationData
    // =============================================

    /**
     * Test : prepareConsultationData retourne le bon format
     */
    public function testPrepareConsultationDataReturnsExpectedFormat(): void
    {
        $demandes = [
            $this->createMock(Demande::class),
            $this->createMock(Demande::class),
        ];
        
        $this->demandeRepository->method('findDemandesNonArchivees')->willReturn($demandes);
        $this->demandeRepository->method('countDemandesNonArchiveesByType')
            ->willReturnCallback(function ($type) {
                return $type === 'installation' ? 5 : 3;
            });

        $data = $this->service->prepareConsultationData();

        $this->assertArrayHasKey('demandes', $data);
        $this->assertArrayHasKey('nbDemandesInstallation', $data);
        $this->assertArrayHasKey('nbDemandesDesinstallation', $data);
        $this->assertCount(2, $data['demandes']);
        $this->assertEquals(5, $data['nbDemandesInstallation']);
        $this->assertEquals(3, $data['nbDemandesDesinstallation']);
    }

    /**
     * Test : prepareConsultationData retourne un tableau vide s'il n'y a pas de demandes
     */
    public function testPrepareConsultationDataReturnsEmptyIfNoDemandes(): void
    {
        $this->demandeRepository->method('findDemandesNonArchivees')->willReturn([]);
        $this->demandeRepository->method('countDemandesNonArchiveesByType')->willReturn(0);

        $data = $this->service->prepareConsultationData();

        $this->assertEmpty($data['demandes']);
        $this->assertEquals(0, $data['nbDemandesInstallation']);
        $this->assertEquals(0, $data['nbDemandesDesinstallation']);
    }

    // =============================================
    // Tests pour archiverDemande
    // =============================================

    /**
     * Test : archiverDemande d'installation réussit
     */
    public function testArchiverDemandeInstallationSuccess(): void
    {
        $salle = $this->createMock(Salle::class);
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->expects($this->once())->method('setEtat')->with('installé-opérationnel');
        
        $demande = $this->createMock(Demande::class);
        $demande->method('getTypeDemande')->willReturn('installation');
        $demande->method('getSystemeAcquisition')->willReturn($sa);
        $demande->method('getSalle')->willReturn($salle);
        $demande->expects($this->once())->method('setStatut')->with('Terminé');
        
        $this->entityManager->expects($this->atLeastOnce())->method('persist');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->service->archiverDemande($demande);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('installation', $result['message']);
    }

    /**
     * Test : archiverDemande de désinstallation libère le SA
     */
    public function testArchiverDemandeDesinstallationReleasesSa(): void
    {
        $salle = $this->createMock(Salle::class);
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->expects($this->once())->method('setEtat')->with('stock-disponible');
        $sa->expects($this->once())->method('setSalle')->with(null);
        
        $demande = $this->createMock(Demande::class);
        $demande->method('getTypeDemande')->willReturn('désinstallation');
        $demande->method('getSystemeAcquisition')->willReturn($sa);
        $demande->method('getSalle')->willReturn($salle);
        $demande->expects($this->once())->method('setStatut')->with('Terminé');
        
        $this->entityManager->expects($this->atLeastOnce())->method('persist');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->service->archiverDemande($demande);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('désinstallation', $result['message']);
    }

    /**
     * Test : archiverDemande avec type inconnu échoue
     */
    public function testArchiverDemandeWithUnknownTypeFails(): void
    {
        $demande = $this->createMock(Demande::class);
        $demande->method('getTypeDemande')->willReturn('type_inconnu');
        
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->service->archiverDemande($demande);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('inconnu', $result['message']);
    }

    /**
     * Test : archiverDemande d'installation sans SA ne plante pas
     */
    public function testArchiverDemandeInstallationWithoutSa(): void
    {
        $demande = $this->createMock(Demande::class);
        $demande->method('getTypeDemande')->willReturn('installation');
        $demande->method('getSystemeAcquisition')->willReturn(null);
        $demande->method('getSalle')->willReturn(null);
        $demande->expects($this->once())->method('setStatut')->with('Terminé');
        
        $this->entityManager->expects($this->atLeastOnce())->method('persist');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->service->archiverDemande($demande);

        $this->assertTrue($result['success']);
    }
}
