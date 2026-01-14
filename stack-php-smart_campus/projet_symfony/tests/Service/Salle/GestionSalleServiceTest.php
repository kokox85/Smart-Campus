<?php

namespace App\Tests\Service\Salle;

use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Repository\BatimentRepository;
use App\Repository\EtageRepository;
use App\Repository\SalleRepository;
use App\Service\Salle\GestionSalleService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour GestionSalleService
 */
class GestionSalleServiceTest extends TestCase
{
    private MockObject $em;
    private MockObject $salleRepository;
    private MockObject $etageRepository;
    private MockObject $batimentRepository;
    private GestionSalleService $service;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->salleRepository = $this->createMock(SalleRepository::class);
        $this->etageRepository = $this->createMock(EtageRepository::class);
        $this->batimentRepository = $this->createMock(BatimentRepository::class);

        $this->service = new GestionSalleService(
            $this->em,
            $this->salleRepository,
            $this->etageRepository,
            $this->batimentRepository
        );
    }

    // ========== Tests createSalle ==========

    public function testCreateSalleSucces(): void
    {
        $etage = $this->createMock(Etage::class);

        $this->etageRepository
            ->method('find')
            ->with(1)
            ->willReturn($etage);

        $this->salleRepository
            ->method('findOneBy')
            ->with(['nomSalle' => 'D109'])
            ->willReturn(null);

        $this->em
            ->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Salle::class));

        $this->em
            ->expects($this->once())
            ->method('flush');

        $result = $this->service->createSalle('D109', 1, 2, 'Nord');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('D109', $result['message']);
        $this->assertStringContainsString('succès', $result['message']);
    }

    public function testCreateSalleNomVide(): void
    {
        $result = $this->service->createSalle('', 1, 2, 'Nord');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('requis', $result['message']);
    }

    public function testCreateSalleExpositionVide(): void
    {
        $result = $this->service->createSalle('D109', 1, 2, '');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('requis', $result['message']);
    }

    public function testCreateSalleEtageInexistant(): void
    {
        $this->etageRepository
            ->method('find')
            ->with(999)
            ->willReturn(null);

        $result = $this->service->createSalle('D109', 999, 2, 'Nord');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('étage', strtolower($result['message']));
        $this->assertStringContainsString('existe pas', $result['message']);
    }

    public function testCreateSalleSalleExistante(): void
    {
        $etage = $this->createMock(Etage::class);
        $salleExistante = $this->createMock(Salle::class);

        $this->etageRepository
            ->method('find')
            ->willReturn($etage);

        $this->salleRepository
            ->method('findOneBy')
            ->with(['nomSalle' => 'D109'])
            ->willReturn($salleExistante);

        $result = $this->service->createSalle('D109', 1, 2, 'Nord');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('existe déjà', $result['message']);
    }

    // ========== Tests prepareGestionData ==========

    public function testPrepareGestionDataRetourneStructureComplete(): void
    {
        $this->salleRepository->method('findAll')->willReturn([]);
        $this->batimentRepository->method('findAll')->willReturn([]);

        $result = $this->service->prepareGestionData();

        $this->assertArrayHasKey('salles', $result);
        $this->assertArrayHasKey('batiments', $result);
        $this->assertArrayHasKey('etages_json', $result);
    }

    public function testPrepareGestionDataRecupereToutesLesSalles(): void
    {
        $salle1 = $this->createMock(Salle::class);
        $salle2 = $this->createMock(Salle::class);

        $this->salleRepository
            ->method('findAll')
            ->willReturn([$salle1, $salle2]);

        $this->batimentRepository->method('findAll')->willReturn([]);

        $result = $this->service->prepareGestionData();

        $this->assertCount(2, $result['salles']);
    }

    public function testPrepareGestionDataRecupereTousLesBatiments(): void
    {
        $batiment1 = $this->createMock(Batiment::class);
        $batiment1->method('getId')->willReturn(1);
        $batiment1->method('getEtages')->willReturn(new \Doctrine\Common\Collections\ArrayCollection());

        $batiment2 = $this->createMock(Batiment::class);
        $batiment2->method('getId')->willReturn(2);
        $batiment2->method('getEtages')->willReturn(new \Doctrine\Common\Collections\ArrayCollection());

        $this->salleRepository->method('findAll')->willReturn([]);
        $this->batimentRepository
            ->method('findAll')
            ->willReturn([$batiment1, $batiment2]);

        $result = $this->service->prepareGestionData();

        $this->assertCount(2, $result['batiments']);
    }

    public function testPrepareGestionDataGenereEtagesJson(): void
    {
        $etage = $this->createMock(Etage::class);
        $etage->method('getId')->willReturn(1);
        $etage->method('getNumeroEtage')->willReturn(2);

        $batiment = $this->createMock(Batiment::class);
        $batiment->method('getId')->willReturn(1);
        $batiment->method('getEtages')->willReturn(new \Doctrine\Common\Collections\ArrayCollection([$etage]));

        $this->salleRepository->method('findAll')->willReturn([]);
        $this->batimentRepository->method('findAll')->willReturn([$batiment]);

        $result = $this->service->prepareGestionData();

        $etagesJson = json_decode($result['etages_json'], true);
        $this->assertArrayHasKey(1, $etagesJson);
        $this->assertCount(1, $etagesJson[1]);
        $this->assertEquals(1, $etagesJson[1][0]['id']);
        $this->assertEquals(2, $etagesJson[1][0]['numero']);
    }
}
