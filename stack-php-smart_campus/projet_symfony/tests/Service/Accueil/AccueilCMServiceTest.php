<?php

namespace App\Tests\Service\Accueil;

use App\Entity\Alerte;
use App\Repository\AlerteRepository;
use App\Repository\SystemeAcquisitionRepository;
use App\Service\Accueil\AccueilCMService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour AccueilCMService
 */
class AccueilCMServiceTest extends TestCase
{
    private MockObject $systemeAcquisitionRepository;
    private MockObject $alerteRepository;
    private AccueilCMService $service;

    protected function setUp(): void
    {
        $this->systemeAcquisitionRepository = $this->createMock(SystemeAcquisitionRepository::class);
        $this->alerteRepository = $this->createMock(AlerteRepository::class);

        $this->service = new AccueilCMService(
            $this->systemeAcquisitionRepository,
            $this->alerteRepository
        );
    }

    public function testPrepareDashboardDataRetourneStructureComplete(): void
    {
        $this->systemeAcquisitionRepository
            ->method('count')
            ->willReturnMap([
                [['etat' => 'stock-disponible'], 5],
                [['etat' => 'à-installer'], 3],
                [['etat' => 'à-désinstaller'], 2],
            ]);

        $this->alerteRepository
            ->method('findRecentAlertes')
            ->with(3)
            ->willReturn([]);

        $result = $this->service->prepareDashboardData();

        $this->assertArrayHasKey('nbSaDisponibles', $result);
        $this->assertArrayHasKey('nbSaInstallation', $result);
        $this->assertArrayHasKey('nbSaDesinstallation', $result);
        $this->assertArrayHasKey('nbDemandesTotal', $result);
        $this->assertArrayHasKey('alertes', $result);
    }

    public function testPrepareDashboardDataCalculeNbSaDisponibles(): void
    {
        $this->systemeAcquisitionRepository
            ->method('count')
            ->willReturnMap([
                [['etat' => 'stock-disponible'], 10],
                [['etat' => 'à-installer'], 0],
                [['etat' => 'à-désinstaller'], 0],
            ]);

        $this->alerteRepository->method('findRecentAlertes')->willReturn([]);

        $result = $this->service->prepareDashboardData();

        $this->assertEquals(10, $result['nbSaDisponibles']);
    }

    public function testPrepareDashboardDataCalculeNbDemandesTotal(): void
    {
        $this->systemeAcquisitionRepository
            ->method('count')
            ->willReturnMap([
                [['etat' => 'stock-disponible'], 0],
                [['etat' => 'à-installer'], 4],
                [['etat' => 'à-désinstaller'], 3],
            ]);

        $this->alerteRepository->method('findRecentAlertes')->willReturn([]);

        $result = $this->service->prepareDashboardData();

        $this->assertEquals(4, $result['nbSaInstallation']);
        $this->assertEquals(3, $result['nbSaDesinstallation']);
        $this->assertEquals(7, $result['nbDemandesTotal']);
    }

    public function testPrepareDashboardDataRecupereAlertesRecentes(): void
    {
        $alerte1 = $this->createMock(Alerte::class);
        $alerte2 = $this->createMock(Alerte::class);

        $this->systemeAcquisitionRepository
            ->method('count')
            ->willReturn(0);

        $this->alerteRepository
            ->method('findRecentAlertes')
            ->with(3)
            ->willReturn([$alerte1, $alerte2]);

        $result = $this->service->prepareDashboardData();

        $this->assertCount(2, $result['alertes']);
    }

    public function testPrepareDashboardDataAvecAucunSa(): void
    {
        $this->systemeAcquisitionRepository
            ->method('count')
            ->willReturn(0);

        $this->alerteRepository->method('findRecentAlertes')->willReturn([]);

        $result = $this->service->prepareDashboardData();

        $this->assertEquals(0, $result['nbSaDisponibles']);
        $this->assertEquals(0, $result['nbSaInstallation']);
        $this->assertEquals(0, $result['nbSaDesinstallation']);
        $this->assertEquals(0, $result['nbDemandesTotal']);
    }
}
