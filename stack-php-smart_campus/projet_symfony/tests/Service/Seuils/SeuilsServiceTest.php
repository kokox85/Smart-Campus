<?php

namespace App\Tests\Service\Seuils;

use App\Entity\SeuilsSalle;
use App\Repository\SeuilsSalleRepository;
use App\Service\Seuils\SeuilsService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour SeuilsService
 */
class SeuilsServiceTest extends TestCase
{
    private MockObject $repository;
    private MockObject $em;
    private SeuilsService $service;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(SeuilsSalleRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);

        $this->service = new SeuilsService($this->repository, $this->em);
    }

    // ========== Tests getGlobalSeuils ==========

    public function testGetGlobalSeuilsRetourneSeuilsExistants(): void
    {
        $seuils = new SeuilsSalle();

        $this->repository
            ->expects($this->once())
            ->method('findGlobalSeuils')
            ->willReturn($seuils);

        $result = $this->service->getGlobalSeuils();

        $this->assertSame($seuils, $result);
    }

    public function testGetGlobalSeuilsRetourneNullSiAucunSeuils(): void
    {
        $this->repository
            ->method('findGlobalSeuils')
            ->willReturn(null);

        $result = $this->service->getGlobalSeuils();

        $this->assertNull($result);
    }

    // ========== Tests fetchOrCreateGlobalSeuils ==========

    public function testFetchOrCreateRetourneSeuilsExistants(): void
    {
        $seuils = new SeuilsSalle();

        $this->repository
            ->method('findGlobalSeuils')
            ->willReturn($seuils);

        $result = $this->service->fetchOrCreateGlobalSeuils();

        $this->assertSame($seuils, $result);
    }

    public function testFetchOrCreateCreeNouveauxSeuilsSiAucunExistant(): void
    {
        $this->repository
            ->method('findGlobalSeuils')
            ->willReturn(null);

        $result = $this->service->fetchOrCreateGlobalSeuils();

        $this->assertInstanceOf(SeuilsSalle::class, $result);
        $this->assertEquals(17.0, $result->getTemperatureOptimaleMin());
        $this->assertEquals(22.4, $result->getTemperatureOptimaleMax());
    }

    // ========== Tests createDefaultSeuils ==========

    public function testCreateDefaultSeuilsValeursParDefaut(): void
    {
        $result = $this->service->createDefaultSeuils();

        $this->assertInstanceOf(SeuilsSalle::class, $result);
        $this->assertEquals(17.0, $result->getTemperatureOptimaleMin());
        $this->assertEquals(22.4, $result->getTemperatureOptimaleMax());
        $this->assertEquals(40.0, $result->getHumiditeOptimaleMin());
        $this->assertEquals(60.0, $result->getHumiditeOptimaleMax());
        $this->assertEquals(400, $result->getCo2OptimalMin());
        $this->assertEquals(1000, $result->getCo2OptimalMax());
    }

    // ========== Tests validateData ==========

    public function testValidateDataDonneesValides(): void
    {
        $data = [
            'temperature_min' => '18',
            'temperature_max' => '22',
            'humidite_min' => '40',
            'humidite_max' => '60',
            'co2_min' => '400',
            'co2_max' => '1000',
        ];

        $result = $this->service->validateData($data);

        $this->assertEquals(18.0, $result['temperature_min']);
        $this->assertEquals(22.0, $result['temperature_max']);
        $this->assertEquals(40.0, $result['humidite_min']);
        $this->assertEquals(60.0, $result['humidite_max']);
        $this->assertEquals(400, $result['co2_min']);
        $this->assertEquals(1000, $result['co2_max']);
    }

    public function testValidateDataDonneesManquantes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Données manquantes');

        $this->service->validateData(['temperature_min' => '18']);
    }

    public function testValidateDataTemperatureHorsLimites(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('température doit être entre 0°C et 40°C');

        $data = [
            'temperature_min' => '-5',
            'temperature_max' => '22',
            'humidite_min' => '40',
            'humidite_max' => '60',
            'co2_min' => '400',
            'co2_max' => '1000',
        ];

        $this->service->validateData($data);
    }

    public function testValidateDataTemperatureMinSupMax(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('température maximale doit être supérieure');

        $data = [
            'temperature_min' => '25',
            'temperature_max' => '20',
            'humidite_min' => '40',
            'humidite_max' => '60',
            'co2_min' => '400',
            'co2_max' => '1000',
        ];

        $this->service->validateData($data);
    }

    public function testValidateDataHumiditeHorsLimites(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('humidité doit être entre 0% et 100%');

        $data = [
            'temperature_min' => '18',
            'temperature_max' => '22',
            'humidite_min' => '40',
            'humidite_max' => '150',
            'co2_min' => '400',
            'co2_max' => '1000',
        ];

        $this->service->validateData($data);
    }

    public function testValidateDataHumiditeMinSupMax(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('humidité maximale doit être supérieure');

        $data = [
            'temperature_min' => '18',
            'temperature_max' => '22',
            'humidite_min' => '70',
            'humidite_max' => '60',
            'co2_min' => '400',
            'co2_max' => '1000',
        ];

        $this->service->validateData($data);
    }

    public function testValidateDataCo2HorsLimites(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CO2 doit être entre 0 ppm et 5000 ppm');

        $data = [
            'temperature_min' => '18',
            'temperature_max' => '22',
            'humidite_min' => '40',
            'humidite_max' => '60',
            'co2_min' => '400',
            'co2_max' => '6000',
        ];

        $this->service->validateData($data);
    }

    public function testValidateDataCo2MinSupMax(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CO2 maximal doit être supérieur');

        $data = [
            'temperature_min' => '18',
            'temperature_max' => '22',
            'humidite_min' => '40',
            'humidite_max' => '60',
            'co2_min' => '1500',
            'co2_max' => '1000',
        ];

        $this->service->validateData($data);
    }

    // ========== Tests applyValuesToSeuils ==========

    public function testApplyValuesToSeuils(): void
    {
        $seuils = new SeuilsSalle();
        $values = [
            'temperature_min' => 19.0,
            'temperature_max' => 23.0,
            'humidite_min' => 45.0,
            'humidite_max' => 55.0,
            'co2_min' => 450,
            'co2_max' => 900,
        ];

        $result = $this->service->applyValuesToSeuils($seuils, $values);

        $this->assertEquals(19.0, $result->getTemperatureOptimaleMin());
        $this->assertEquals(23.0, $result->getTemperatureOptimaleMax());
        $this->assertEquals(45.0, $result->getHumiditeOptimaleMin());
        $this->assertEquals(55.0, $result->getHumiditeOptimaleMax());
        $this->assertEquals(450, $result->getCo2OptimalMin());
        $this->assertEquals(900, $result->getCo2OptimalMax());
    }

    // ========== Tests saveSeuils ==========

    public function testSaveSeuilsPersistEtFlush(): void
    {
        $seuils = new SeuilsSalle();

        $this->em
            ->expects($this->once())
            ->method('persist')
            ->with($seuils);

        $this->em
            ->expects($this->once())
            ->method('flush');

        $this->service->saveSeuils($seuils);
    }

    // ========== Tests preview ==========

    public function testPreviewRetourneSeuilsCalcules(): void
    {
        $data = [
            'temperature_min' => '18',
            'temperature_max' => '22',
            'humidite_min' => '40',
            'humidite_max' => '60',
            'co2_min' => '400',
            'co2_max' => '1000',
        ];

        $result = $this->service->preview($data);

        $this->assertIsArray($result);
    }
}
