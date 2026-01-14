<?php

namespace App\Tests\Service\Historique;

use App\Entity\Batiment;
use App\Entity\Salle;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Service\Capture\Capture;
use App\Service\Historique\HistoriqueChartService;
use App\Service\Historique\HistoriqueService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour HistoriqueService
 */
class HistoriqueServiceTest extends TestCase
{
    private MockObject $batimentRepository;
    private MockObject $salleRepository;
    private MockObject $captureService;
    private MockObject $chartService;
    private HistoriqueService $service;

    protected function setUp(): void
    {
        $this->batimentRepository = $this->createMock(BatimentRepository::class);
        $this->salleRepository = $this->createMock(SalleRepository::class);
        $this->captureService = $this->createMock(Capture::class);
        $this->chartService = $this->createMock(HistoriqueChartService::class);

        $this->service = new HistoriqueService(
            $this->batimentRepository,
            $this->salleRepository,
            $this->captureService,
            $this->chartService
        );
    }

    public function testPrepareHistoriqueDataRetourneStructureComplete(): void
    {
        $this->batimentRepository
            ->method('findAll')
            ->willReturn([]);

        $result = $this->service->prepareHistoriqueData([]);

        $this->assertArrayHasKey('batiments', $result);
        $this->assertArrayHasKey('salles', $result);
        $this->assertArrayHasKey('salle', $result);
        $this->assertArrayHasKey('donneesTemperature', $result);
        $this->assertArrayHasKey('donneesCO2', $result);
        $this->assertArrayHasKey('donneesHumidite', $result);
        $this->assertArrayHasKey('batimentSelectionne', $result);
        $this->assertArrayHasKey('salleSelectionnee', $result);
        $this->assertArrayHasKey('dateDebut', $result);
        $this->assertArrayHasKey('dateFin', $result);
    }

    public function testPrepareHistoriqueDataRecupereTousLesBatiments(): void
    {
        $batiment1 = $this->createMock(Batiment::class);
        $batiment2 = $this->createMock(Batiment::class);

        $this->batimentRepository
            ->method('findAll')
            ->willReturn([$batiment1, $batiment2]);

        $result = $this->service->prepareHistoriqueData([]);

        $this->assertCount(2, $result['batiments']);
    }

    public function testPrepareHistoriqueDataSansFiltresRetourneDonneesVides(): void
    {
        $this->batimentRepository->method('findAll')->willReturn([]);

        $result = $this->service->prepareHistoriqueData([]);

        $this->assertEquals([], $result['salles']);
        $this->assertNull($result['salle']);
        $this->assertEquals('[]', $result['donneesTemperature']);
        $this->assertEquals('[]', $result['donneesCO2']);
        $this->assertEquals('[]', $result['donneesHumidite']);
    }

    public function testPrepareHistoriqueDataAvecBatimentRecupereSalles(): void
    {
        $batiment = $this->createMock(Batiment::class);
        $salle1 = $this->createMock(Salle::class);
        $salle2 = $this->createMock(Salle::class);

        $this->batimentRepository
            ->method('findAll')
            ->willReturn([$batiment]);

        $this->batimentRepository
            ->method('find')
            ->with(1)
            ->willReturn($batiment);

        $this->salleRepository
            ->method('findByBatiment')
            ->with($batiment)
            ->willReturn([$salle1, $salle2]);

        $result = $this->service->prepareHistoriqueData(['batimentId' => 1]);

        $this->assertCount(2, $result['salles']);
        $this->assertEquals(1, $result['batimentSelectionne']);
    }

    public function testPrepareHistoriqueDataAvecBatimentInexistant(): void
    {
        $this->batimentRepository->method('findAll')->willReturn([]);
        $this->batimentRepository->method('find')->with(999)->willReturn(null);

        $result = $this->service->prepareHistoriqueData(['batimentId' => 999]);

        $this->assertEquals([], $result['salles']);
    }

    public function testPrepareHistoriqueDataAvecTousLesFiltres(): void
    {
        $batiment = $this->createMock(Batiment::class);
        $salle = $this->createMock(Salle::class);
        $salle->method('getDbname')->willReturn('salle_d109');
        $salle->method('getNomSalle')->willReturn('D109');

        $this->batimentRepository->method('findAll')->willReturn([$batiment]);
        $this->batimentRepository->method('find')->willReturn($batiment);
        $this->salleRepository->method('findByBatiment')->willReturn([$salle]);
        $this->salleRepository->method('find')->with(1)->willReturn($salle);

        $this->captureService
            ->method('getInterval')
            ->willReturn([]);

        $this->chartService
            ->method('transformerEnPointsGraphique')
            ->willReturn(['temperature' => [], 'co2' => [], 'humidite' => []]);

        $filtres = [
            'batimentId' => 1,
            'salleId' => 1,
            'dateDebut' => '2026-01-01',
            'dateFin' => '2026-01-13',
        ];

        $result = $this->service->prepareHistoriqueData($filtres);

        $this->assertSame($salle, $result['salle']);
        $this->assertEquals('2026-01-01', $result['dateDebut']);
        $this->assertEquals('2026-01-13', $result['dateFin']);
    }

    public function testPrepareHistoriqueDataSalleSansDbname(): void
    {
        $batiment = $this->createMock(Batiment::class);
        $salle = $this->createMock(Salle::class);
        $salle->method('getDbname')->willReturn(null);

        $this->batimentRepository->method('findAll')->willReturn([$batiment]);
        $this->batimentRepository->method('find')->willReturn($batiment);
        $this->salleRepository->method('findByBatiment')->willReturn([$salle]);
        $this->salleRepository->method('find')->willReturn($salle);

        $this->chartService
            ->method('transformerEnPointsGraphique')
            ->willReturn(['temperature' => [], 'co2' => [], 'humidite' => []]);

        $filtres = [
            'batimentId' => 1,
            'salleId' => 1,
            'dateDebut' => '2026-01-01',
            'dateFin' => '2026-01-13',
        ];

        $result = $this->service->prepareHistoriqueData($filtres);

        // Ne doit pas appeler getInterval car pas de dbname
        $this->assertEquals('[]', $result['donneesTemperature']);
    }

    public function testPrepareHistoriqueDataGereExceptionCapture(): void
    {
        $batiment = $this->createMock(Batiment::class);
        $salle = $this->createMock(Salle::class);
        $salle->method('getDbname')->willReturn('salle_d109');
        $salle->method('getNomSalle')->willReturn('D109');

        $this->batimentRepository->method('findAll')->willReturn([$batiment]);
        $this->batimentRepository->method('find')->willReturn($batiment);
        $this->salleRepository->method('findByBatiment')->willReturn([$salle]);
        $this->salleRepository->method('find')->willReturn($salle);

        $this->captureService
            ->method('getInterval')
            ->willThrowException(new \Exception('API error'));

        $this->chartService
            ->method('transformerEnPointsGraphique')
            ->willReturn(['temperature' => [], 'co2' => [], 'humidite' => []]);

        $filtres = [
            'batimentId' => 1,
            'salleId' => 1,
            'dateDebut' => '2026-01-01',
            'dateFin' => '2026-01-13',
        ];

        // Ne doit pas lever d'exception
        $result = $this->service->prepareHistoriqueData($filtres);

        $this->assertArrayHasKey('donneesTemperature', $result);
    }
}
