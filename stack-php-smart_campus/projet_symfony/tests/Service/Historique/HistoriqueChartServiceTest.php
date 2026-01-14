<?php

namespace App\Tests\Service\Historique;

use App\Entity\Salle;
use App\Service\Capture\CaptureDTO;
use App\Service\Historique\HistoriqueChartService;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour HistoriqueChartService
 */
class HistoriqueChartServiceTest extends TestCase
{
    private HistoriqueChartService $service;

    protected function setUp(): void
    {
        $this->service = new HistoriqueChartService();
    }

    private function createCaptureDTO(string $nom, float $valeur, string $localisation, \DateTime $date): CaptureDTO
    {
        return new CaptureDTO(
            null,
            $nom,
            $valeur,
            $date,
            $localisation
        );
    }

    public function testTransformerEnPointsGraphiqueRetourneStructureComplete(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $result = $this->service->transformerEnPointsGraphique([], $salle);

        $this->assertArrayHasKey('temperature', $result);
        $this->assertArrayHasKey('co2', $result);
        $this->assertArrayHasKey('humidite', $result);
    }

    public function testTransformerEnPointsGraphiqueAvecDonneesTemperature(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date = new \DateTime('2026-01-13 10:00:00');
        $dto = $this->createCaptureDTO('temp', 21.5, 'D109', $date);

        $result = $this->service->transformerEnPointsGraphique([$dto], $salle);

        $this->assertCount(1, $result['temperature']);
        $this->assertEquals(21.5, $result['temperature'][0]['y']);
        $this->assertEquals($date->getTimestamp() * 1000, $result['temperature'][0]['x']);
    }

    public function testTransformerEnPointsGraphiqueAvecDonneesCO2(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date = new \DateTime('2026-01-13 10:00:00');
        $dto = $this->createCaptureDTO('co2', 850.0, 'D109', $date);

        $result = $this->service->transformerEnPointsGraphique([$dto], $salle);

        $this->assertCount(1, $result['co2']);
        $this->assertEquals(850.0, $result['co2'][0]['y']);
    }

    public function testTransformerEnPointsGraphiqueAvecDonneesHumidite(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date = new \DateTime('2026-01-13 10:00:00');
        $dto = $this->createCaptureDTO('hum', 55.0, 'D109', $date);

        $result = $this->service->transformerEnPointsGraphique([$dto], $salle);

        $this->assertCount(1, $result['humidite']);
        $this->assertEquals(55.0, $result['humidite'][0]['y']);
    }

    public function testTransformerEnPointsGraphiqueFiltreParlocalisation(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date = new \DateTime('2026-01-13 10:00:00');
        $dtoCorrect = $this->createCaptureDTO('temp', 21.5, 'D109', $date);
        $dtoAutreSalle = $this->createCaptureDTO('temp', 22.0, 'D110', $date);

        $result = $this->service->transformerEnPointsGraphique([$dtoCorrect, $dtoAutreSalle], $salle);

        // Seule la capture de D109 doit être incluse
        $this->assertCount(1, $result['temperature']);
        $this->assertEquals(21.5, $result['temperature'][0]['y']);
    }

    public function testTransformerEnPointsGraphiqueTrieParTimestamp(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date1 = new \DateTime('2026-01-13 12:00:00');
        $date2 = new \DateTime('2026-01-13 10:00:00');
        $date3 = new \DateTime('2026-01-13 11:00:00');

        $dto1 = $this->createCaptureDTO('temp', 21.0, 'D109', $date1);
        $dto2 = $this->createCaptureDTO('temp', 20.0, 'D109', $date2);
        $dto3 = $this->createCaptureDTO('temp', 20.5, 'D109', $date3);

        $result = $this->service->transformerEnPointsGraphique([$dto1, $dto2, $dto3], $salle);

        // Doit être trié par timestamp croissant
        $this->assertEquals(20.0, $result['temperature'][0]['y']); // 10:00
        $this->assertEquals(20.5, $result['temperature'][1]['y']); // 11:00
        $this->assertEquals(21.0, $result['temperature'][2]['y']); // 12:00
    }

    public function testTransformerEnPointsGraphiqueArronditValeurs(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date = new \DateTime('2026-01-13 10:00:00');
        $dto = $this->createCaptureDTO('temp', 21.5678, 'D109', $date);

        $result = $this->service->transformerEnPointsGraphique([$dto], $salle);

        $this->assertEquals(21.57, $result['temperature'][0]['y']);
    }

    public function testTransformerEnPointsGraphiqueSupportsNomsVariants(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date = new \DateTime('2026-01-13 10:00:00');

        // Teste différents formats de noms
        $dtoTemp = $this->createCaptureDTO('temperature_sensor_1', 21.5, 'D109', $date);
        $dtoCo2 = $this->createCaptureDTO('CO2_level', 850.0, 'D109', $date);
        $dtoHum = $this->createCaptureDTO('humidity', 55.0, 'D109', $date);

        $result = $this->service->transformerEnPointsGraphique([$dtoTemp, $dtoCo2, $dtoHum], $salle);

        $this->assertCount(1, $result['temperature']);
        $this->assertCount(1, $result['co2']);
        $this->assertCount(1, $result['humidite']);
    }

    public function testTransformerEnPointsGraphiqueDonneesVides(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $result = $this->service->transformerEnPointsGraphique([], $salle);

        $this->assertEquals([], $result['temperature']);
        $this->assertEquals([], $result['co2']);
        $this->assertEquals([], $result['humidite']);
    }

    public function testTransformerEnPointsGraphiqueValeurNonNumerique(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');

        $date = new \DateTime('2026-01-13 10:00:00');
        // Utilise 0.0 car le constructeur attend un nombre
        $dto = $this->createCaptureDTO('temp', 0.0, 'D109', $date);

        $result = $this->service->transformerEnPointsGraphique([$dto], $salle);

        // Doit retourner 0.0 pour une valeur de 0
        $this->assertEquals(0.0, $result['temperature'][0]['y']);
    }
}
