<?php

namespace App\Tests\Service\Salle;

use App\Entity\Etage;
use App\Entity\Salle;
use App\Repository\EtageRepository;
use App\Repository\SalleRepository;
use App\Service\Salle\ModifierSalleService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour ModifierSalleService
 */
class ModifierSalleServiceTest extends TestCase
{
    private MockObject $em;
    private MockObject $salleRepository;
    private MockObject $etageRepository;
    private ModifierSalleService $service;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->salleRepository = $this->createMock(SalleRepository::class);
        $this->etageRepository = $this->createMock(EtageRepository::class);

        $this->service = new ModifierSalleService(
            $this->em,
            $this->salleRepository,
            $this->etageRepository
        );
    }

    // ========== Tests getSalleByNom ==========

    public function testGetSalleByNomTrouveSalle(): void
    {
        $salle = $this->createMock(Salle::class);

        $this->salleRepository
            ->method('findOneBy')
            ->with(['nomSalle' => 'D109'])
            ->willReturn($salle);

        $result = $this->service->getSalleByNom('D109');

        $this->assertSame($salle, $result);
    }

    public function testGetSalleByNomRetourneNullSiInexistante(): void
    {
        $this->salleRepository
            ->method('findOneBy')
            ->with(['nomSalle' => 'INEXISTANTE'])
            ->willReturn(null);

        $result = $this->service->getSalleByNom('INEXISTANTE');

        $this->assertNull($result);
    }

    // ========== Tests modifierSalle ==========

    public function testModifierSalleSucces(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getId')->willReturn(1);

        $etage = $this->createMock(Etage::class);

        $this->etageRepository
            ->method('findOneBy')
            ->with(['numero_etage' => 2])
            ->willReturn($etage);

        $this->salleRepository
            ->method('findOneBy')
            ->with(['nomSalle' => 'D110'])
            ->willReturn(null);

        $salle->expects($this->once())->method('setNomSalle')->with('D110');
        $salle->expects($this->once())->method('setEtage')->with($etage);
        $salle->expects($this->once())->method('setNombreFenetre')->with(3);
        $salle->expects($this->once())->method('setExposition')->with('Sud');

        $this->em->expects($this->once())->method('flush');

        $data = [
            'nom_salle' => 'd110',
            'etage' => '2',
            'nb_fenetres' => 3,
            'exposition' => 'Sud',
        ];

        $result = $this->service->modifierSalle($salle, $data);

        $this->assertTrue($result['success']);
        $this->assertEquals('D110', $result['nouveauNom']);
        $this->assertStringContainsString('succès', $result['message']);
    }

    public function testModifierSalleEtageInexistant(): void
    {
        $salle = $this->createMock(Salle::class);

        $this->etageRepository
            ->method('findOneBy')
            ->with(['numero_etage' => 99])
            ->willReturn(null);

        $data = [
            'nom_salle' => 'D110',
            'etage' => '99',
            'nb_fenetres' => 3,
            'exposition' => 'Sud',
        ];

        $result = $this->service->modifierSalle($salle, $data);

        $this->assertFalse($result['success']);
        $this->assertNull($result['nouveauNom']);
        $this->assertStringContainsString('99', $result['message']);
        $this->assertStringContainsString('existe pas', $result['message']);
    }

    public function testModifierSalleNomDejaUtilise(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getId')->willReturn(1);

        $autreSalle = $this->createMock(Salle::class);
        $autreSalle->method('getId')->willReturn(2);

        $etage = $this->createMock(Etage::class);

        $this->etageRepository
            ->method('findOneBy')
            ->willReturn($etage);

        $this->salleRepository
            ->method('findOneBy')
            ->with(['nomSalle' => 'D110'])
            ->willReturn($autreSalle);

        $data = [
            'nom_salle' => 'd110',
            'etage' => '2',
            'nb_fenetres' => 3,
            'exposition' => 'Sud',
        ];

        $result = $this->service->modifierSalle($salle, $data);

        $this->assertFalse($result['success']);
        $this->assertNull($result['nouveauNom']);
        $this->assertStringContainsString('déjà utilisé', $result['message']);
    }

    public function testModifierSalleMemeNomAutorise(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getId')->willReturn(1);

        $etage = $this->createMock(Etage::class);

        $this->etageRepository
            ->method('findOneBy')
            ->willReturn($etage);

        // La même salle est trouvée (même ID)
        $this->salleRepository
            ->method('findOneBy')
            ->with(['nomSalle' => 'D109'])
            ->willReturn($salle);

        $salle->expects($this->once())->method('setNomSalle');
        $this->em->expects($this->once())->method('flush');

        $data = [
            'nom_salle' => 'd109',
            'etage' => '2',
            'nb_fenetres' => 3,
            'exposition' => 'Sud',
        ];

        $result = $this->service->modifierSalle($salle, $data);

        $this->assertTrue($result['success']);
    }

    public function testModifierSalleConvertitNomEnMajuscules(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getId')->willReturn(1);

        $etage = $this->createMock(Etage::class);

        $this->etageRepository->method('findOneBy')->willReturn($etage);
        $this->salleRepository->method('findOneBy')->willReturn(null);

        $salle->expects($this->once())->method('setNomSalle')->with('D110');

        $data = [
            'nom_salle' => 'd110',
            'etage' => '2',
            'nb_fenetres' => 3,
            'exposition' => 'Sud',
        ];

        $result = $this->service->modifierSalle($salle, $data);

        $this->assertEquals('D110', $result['nouveauNom']);
    }

    // ========== Tests prepareModificationData ==========

    public function testPrepareModificationDataRetourneStructure(): void
    {
        $salle = $this->createMock(Salle::class);
        $etage1 = $this->createMock(Etage::class);
        $etage2 = $this->createMock(Etage::class);

        $this->etageRepository
            ->method('findAll')
            ->willReturn([$etage1, $etage2]);

        $result = $this->service->prepareModificationData($salle);

        $this->assertArrayHasKey('salle', $result);
        $this->assertArrayHasKey('etages', $result);
        $this->assertSame($salle, $result['salle']);
        $this->assertCount(2, $result['etages']);
    }
}
