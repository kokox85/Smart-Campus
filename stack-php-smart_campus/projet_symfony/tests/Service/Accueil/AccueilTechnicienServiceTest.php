<?php

namespace App\Tests\Service\Accueil;

use App\Entity\Demande;
use App\Repository\DemandeRepository;
use App\Repository\SystemeAcquisitionRepository;
use App\Service\Accueil\AccueilTechnicienService;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour AccueilTechnicienService
 */
class AccueilTechnicienServiceTest extends TestCase
{
    private AccueilTechnicienService $service;
    private DemandeRepository $demandeRepository;
    private SystemeAcquisitionRepository $saRepository;

    protected function setUp(): void
    {
        $this->demandeRepository = $this->createMock(DemandeRepository::class);
        $this->saRepository = $this->createMock(SystemeAcquisitionRepository::class);
        
        $this->service = new AccueilTechnicienService(
            $this->demandeRepository,
            $this->saRepository
        );
    }

    /**
     * Test : prepareDashboardData retourne toutes les clés attendues
     */
    public function testPrepareDashboardDataReturnsExpectedKeys(): void
    {
        $this->demandeRepository->method('count')->willReturn(5);
        $this->demandeRepository->method('findOldestByStatut')->willReturn([]);
        $this->saRepository->method('countByEtats')->willReturn(10);

        $data = $this->service->prepareDashboardData();

        $this->assertArrayHasKey('demandesEnAttente', $data);
        $this->assertArrayHasKey('demandesAnciennes', $data);
        $this->assertArrayHasKey('saInstalle', $data);
        $this->assertArrayHasKey('saStock', $data);
        $this->assertArrayHasKey('saIntervention', $data);
    }

    /**
     * Test : Le comptage des demandes en attente est correct
     */
    public function testDemandesEnAttenteCount(): void
    {
        $this->demandeRepository->expects($this->once())
            ->method('count')
            ->with(['statut' => 'En cours'])
            ->willReturn(7);
        
        $this->demandeRepository->method('findOldestByStatut')->willReturn([]);
        $this->saRepository->method('countByEtats')->willReturn(0);

        $data = $this->service->prepareDashboardData();

        $this->assertEquals(7, $data['demandesEnAttente']);
    }

    /**
     * Test : Les 3 demandes les plus anciennes sont récupérées
     */
    public function testDemandesAnciennesLimit(): void
    {
        $demandes = [
            $this->createMock(Demande::class),
            $this->createMock(Demande::class),
            $this->createMock(Demande::class),
        ];

        $this->demandeRepository->method('count')->willReturn(0);
        $this->demandeRepository->expects($this->once())
            ->method('findOldestByStatut')
            ->with('En cours', 3)
            ->willReturn($demandes);
        $this->saRepository->method('countByEtats')->willReturn(0);

        $data = $this->service->prepareDashboardData();

        $this->assertCount(3, $data['demandesAnciennes']);
    }

    /**
     * Test : Le comptage des SA installés utilise les bons états
     */
    public function testSaInstallesCountUsesCorrectStates(): void
    {
        $this->demandeRepository->method('count')->willReturn(0);
        $this->demandeRepository->method('findOldestByStatut')->willReturn([]);
        
        $this->saRepository->expects($this->exactly(3))
            ->method('countByEtats')
            ->willReturnCallback(function ($etats) {
                if (in_array('installé-opérationnel', $etats)) {
                    return 15; // SA installés
                }
                if (in_array('stock-disponible', $etats)) {
                    return 8; // SA en stock
                }
                if (in_array('à-installer', $etats)) {
                    return 3; // SA intervention
                }
                return 0;
            });

        $data = $this->service->prepareDashboardData();

        $this->assertEquals(15, $data['saInstalle']);
        $this->assertEquals(8, $data['saStock']);
        $this->assertEquals(3, $data['saIntervention']);
    }

    /**
     * Test : Les données sont cohérentes même avec des valeurs nulles
     */
    public function testDashboardDataWithZeroValues(): void
    {
        $this->demandeRepository->method('count')->willReturn(0);
        $this->demandeRepository->method('findOldestByStatut')->willReturn([]);
        $this->saRepository->method('countByEtats')->willReturn(0);

        $data = $this->service->prepareDashboardData();

        $this->assertEquals(0, $data['demandesEnAttente']);
        $this->assertEmpty($data['demandesAnciennes']);
        $this->assertEquals(0, $data['saInstalle']);
        $this->assertEquals(0, $data['saStock']);
        $this->assertEquals(0, $data['saIntervention']);
    }
}
