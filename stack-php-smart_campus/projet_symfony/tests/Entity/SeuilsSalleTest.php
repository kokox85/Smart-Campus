<?php

namespace App\Tests\Entity;

use App\Entity\SeuilsSalle;
use App\Entity\Salle;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité SeuilsSalle
 */
class SeuilsSalleTest extends TestCase
{
    public function testSeuilsSalleCreation(): void
    {
        $seuils = new SeuilsSalle();
        
        $this->assertNull($seuils->getId());
    }

    public function testSetAndGetTemperatureOptimaleMin(): void
    {
        $seuils = new SeuilsSalle();
        $seuils->setTemperatureOptimaleMin(18.0);
        
        $this->assertEquals(18.0, $seuils->getTemperatureOptimaleMin());
    }

    public function testSetAndGetTemperatureOptimaleMax(): void
    {
        $seuils = new SeuilsSalle();
        $seuils->setTemperatureOptimaleMax(24.0);
        
        $this->assertEquals(24.0, $seuils->getTemperatureOptimaleMax());
    }

    public function testSetAndGetHumiditeOptimaleMin(): void
    {
        $seuils = new SeuilsSalle();
        $seuils->setHumiditeOptimaleMin(40.0);
        
        $this->assertEquals(40.0, $seuils->getHumiditeOptimaleMin());
    }

    public function testSetAndGetHumiditeOptimaleMax(): void
    {
        $seuils = new SeuilsSalle();
        $seuils->setHumiditeOptimaleMax(60.0);
        
        $this->assertEquals(60.0, $seuils->getHumiditeOptimaleMax());
    }

    public function testSetAndGetCo2OptimalMin(): void
    {
        $seuils = new SeuilsSalle();
        $seuils->setCo2OptimalMin(400);
        
        $this->assertEquals(400, $seuils->getCo2OptimalMin());
    }

    public function testSetAndGetCo2OptimalMax(): void
    {
        $seuils = new SeuilsSalle();
        $seuils->setCo2OptimalMax(1000);
        
        $this->assertEquals(1000, $seuils->getCo2OptimalMax());
    }



    public function testFluentInterface(): void
    {
        $seuils = new SeuilsSalle();
        
        $result = $seuils
            ->setTemperatureOptimaleMin(17.0)
            ->setTemperatureOptimaleMax(23.0)
            ->setHumiditeOptimaleMin(35.0)
            ->setHumiditeOptimaleMax(65.0)
            ->setCo2OptimalMin(350)
            ->setCo2OptimalMax(900);
        
        $this->assertInstanceOf(SeuilsSalle::class, $result);
        $this->assertEquals(17.0, $seuils->getTemperatureOptimaleMin());
    }
}
