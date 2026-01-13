<?php

namespace App\Tests\Service\DonneesSalle;

use App\Service\DonneesSalle\DonneesAnalysisService;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour DonneesAnalysisService
 */
class DonneesAnalysisServiceTest extends TestCase
{
    private DonneesAnalysisService $service;

    protected function setUp(): void
    {
        $this->service = new DonneesAnalysisService();
    }

    // ========== Tests Température Hiver ==========

    public function testTemperatureOptimaleHiver(): void
    {
        // En hiver (janvier), 19°C est optimal (17-21)
        $result = $this->service->calculerPourcentageEtStatut('temperature', 19.0);

        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('Optimal', $result['statutLabel']);
        $this->assertStringContainsString('17-21', $result['labelIdeal']);
    }

    public function testTemperatureFroideHiver(): void
    {
        // 15°C est froid en hiver (< 17 mais >= 14)
        $result = $this->service->calculerPourcentageEtStatut('temperature', 15.0);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Froid', $result['statutLabel']);
    }

    public function testTemperatureChaudeHiver(): void
    {
        // 22°C est chaud en hiver (> 21 mais <= 23)
        $result = $this->service->calculerPourcentageEtStatut('temperature', 22.0);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Chaud', $result['statutLabel']);
    }

    public function testTemperatureCritiqueBasseHiver(): void
    {
        // 10°C est critique en hiver (< 14)
        $result = $this->service->calculerPourcentageEtStatut('temperature', 10.0);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    public function testTemperatureCritiqueHauteHiver(): void
    {
        // 25°C est critique en hiver (> 23)
        $result = $this->service->calculerPourcentageEtStatut('temperature', 25.0);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    // ========== Tests CO2 ==========

    public function testCo2Optimal(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('co2', 600.0);

        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('Optimal', $result['statutLabel']);
        $this->assertStringContainsString('440-1000', $result['labelIdeal']);
    }

    public function testCo2Modere(): void
    {
        // 1200 ppm est modéré (>= 1000 et < 1500)
        $result = $this->service->calculerPourcentageEtStatut('co2', 1200.0);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Modéré', $result['statutLabel']);
    }

    public function testCo2Eleve(): void
    {
        // 1600 ppm est élevé (>= 1500)
        $result = $this->service->calculerPourcentageEtStatut('co2', 1600.0);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Élevé', $result['statutLabel']);
    }

    // ========== Tests Humidité ==========

    public function testHumiditeOptimale(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('humidite', 50.0);

        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('Optimal', $result['statutLabel']);
        $this->assertStringContainsString('40-60', $result['labelIdeal']);
    }

    public function testHumiditeFaible(): void
    {
        // 37% est faible (< 40 mais >= 35)
        $result = $this->service->calculerPourcentageEtStatut('humidite', 37.0);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Faible', $result['statutLabel']);
    }

    public function testHumiditeElevee(): void
    {
        // 62% est élevé (> 60 mais < 65)
        $result = $this->service->calculerPourcentageEtStatut('humidite', 62.0);

        $this->assertEquals('warning', $result['statutClasse']);
        $this->assertEquals('Élevé', $result['statutLabel']);
    }

    public function testHumiditeCritiqueBasse(): void
    {
        // 30% est critique (< 35)
        $result = $this->service->calculerPourcentageEtStatut('humidite', 30.0);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    public function testHumiditeCritiqueHaute(): void
    {
        // 70% est critique (>= 65)
        $result = $this->service->calculerPourcentageEtStatut('humidite', 70.0);

        $this->assertEquals('danger-haut', $result['statutClasse']);
        $this->assertEquals('Critique', $result['statutLabel']);
    }

    // ========== Tests Pourcentage ==========

    public function testPourcentageTemperatureMinimum(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('temperature', 0.0);
        $this->assertEquals(0, $result['pourcentage']);
    }

    public function testPourcentageTemperatureMaximum(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('temperature', 40.0);
        $this->assertEquals(100, $result['pourcentage']);
    }

    public function testPourcentageTemperatureMilieu(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('temperature', 20.0);
        $this->assertEquals(50, $result['pourcentage']);
    }

    public function testPourcentageCo2Minimum(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('co2', 400.0);
        $this->assertEquals(0, $result['pourcentage']);
    }

    public function testPourcentageCo2Maximum(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('co2', 2000.0);
        $this->assertEquals(100, $result['pourcentage']);
    }

    // ========== Tests Type Inconnu ==========

    public function testTypeInconnuRetourneDefaut(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('inconnu', 50.0);

        $this->assertEquals(0, $result['pourcentage']);
        $this->assertEquals('optimal', $result['statutClasse']);
        $this->assertEquals('—', $result['statutLabel']);
        $this->assertEquals('—', $result['labelIdeal']);
    }

    // ========== Tests Normalisation Nom ==========

    public function testNomEnMajuscules(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('TEMPERATURE', 20.0);
        $this->assertEquals('optimal', $result['statutClasse']);
    }

    public function testNomMixte(): void
    {
        $result = $this->service->calculerPourcentageEtStatut('Temperature', 20.0);
        $this->assertEquals('optimal', $result['statutClasse']);
    }
}
