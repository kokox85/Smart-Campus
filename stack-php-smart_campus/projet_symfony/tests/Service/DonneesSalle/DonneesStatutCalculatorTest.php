<?php

namespace App\Tests\Service\DonneesSalle;

use App\Entity\SeuilsSalle;
use App\Repository\SeuilsSalleRepository;
use App\Service\DonneesSalle\DonneesStatutCalculator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour DonneesStatutCalculator
 */
class DonneesStatutCalculatorTest extends TestCase
{
    private MockObject $seuilsRepository;
    private DonneesStatutCalculator $calculator;

    protected function setUp(): void
    {
        $this->seuilsRepository = $this->createMock(SeuilsSalleRepository::class);
        $this->calculator = new DonneesStatutCalculator($this->seuilsRepository);
    }

    private function createSeuilsParDefaut(): SeuilsSalle
    {
        // Les valeurs critiques sont calculées automatiquement depuis les valeurs optimales
        $seuils = new SeuilsSalle();
        $seuils->setTemperatureOptimaleMin(18.0);
        $seuils->setTemperatureOptimaleMax(22.0);
        $seuils->setCo2OptimalMin(400);
        $seuils->setCo2OptimalMax(1000);
        $seuils->setHumiditeOptimaleMin(40.0);
        $seuils->setHumiditeOptimaleMax(60.0);

        return $seuils;
    }

    // ========== Tests Température ==========

    public function testTemperatureOptimale(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 20.0, $seuils);

        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('Optimal', $result['statutLabel']);
    }

    public function testTemperatureFroide(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 16.0, $seuils);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Froid', $result['statutLabel']);
    }

    public function testTemperatureChaude(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 24.0, $seuils);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Chaud', $result['statutLabel']);
    }

    public function testTemperatureCritiqueBasse(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 10.0, $seuils);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    public function testTemperatureCritiqueHaute(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 30.0, $seuils);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    // ========== Tests CO2 ==========

    public function testCo2Optimal(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('co2', 800.0, $seuils);

        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('Optimal', $result['statutLabel']);
    }

    public function testCo2Modere(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('co2', 1200.0, $seuils);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Modéré', $result['statutLabel']);
    }

    public function testCo2Critique(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('co2', 1600.0, $seuils);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Élevé', $result['statutLabel']);
    }

    // ========== Tests Humidité ==========

    public function testHumiditeOptimale(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('humidite', 50.0, $seuils);

        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('Optimal', $result['statutLabel']);
    }

    public function testHumiditeFaible(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('humidite', 35.0, $seuils);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Faible', $result['statutLabel']);
    }

    public function testHumiditeElevee(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        // 62% est élevé (> 60 optimal max mais < 65 critique max)
        $result = $this->calculator->calculerPourcentageEtStatut('humidite', 62.0, $seuils);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Élevé', $result['statutLabel']);
    }

    public function testHumiditeCritiqueBasse(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('humidite', 25.0, $seuils);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    public function testHumiditeCritiqueHaute(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('humidite', 75.0, $seuils);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    // ========== Tests Pourcentage ==========

    public function testPourcentageTemperatureMin(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 0.0, $seuils);

        $this->assertEquals(0, $result['pourcentage']);
    }

    public function testPourcentageTemperatureMax(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 40.0, $seuils);

        $this->assertEquals(100, $result['pourcentage']);
    }

    // ========== Tests Label Idéal ==========

    public function testLabelIdealTemperature(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 20.0, $seuils);

        $this->assertStringContainsString('18', $result['labelIdeal']);
        $this->assertStringContainsString('22', $result['labelIdeal']);
    }

    public function testLabelIdealCo2(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('co2', 800.0, $seuils);

        $this->assertStringContainsString('400', $result['labelIdeal']);
        $this->assertStringContainsString('1000', $result['labelIdeal']);
    }

    // ========== Tests Type Inconnu ==========

    public function testTypeInconnu(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $result = $this->calculator->calculerPourcentageEtStatut('inconnu', 50.0, $seuils);

        $this->assertEquals(0, $result['pourcentage']);
        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('—', $result['statutLabel']);
    }

    // ========== Tests Seuils depuis Repository ==========

    public function testUtiliseSeuilsDepuisRepositorySiNonFournis(): void
    {
        $seuils = $this->createSeuilsParDefaut();

        $this->seuilsRepository
            ->method('findOneBy')
            ->with([])
            ->willReturn($seuils);

        $result = $this->calculator->calculerPourcentageEtStatut('temperature', 20.0);

        $this->assertEquals('optimal', $result['statutClasse']);
    }
}
