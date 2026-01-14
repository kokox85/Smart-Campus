<?php

namespace App\Tests\Entity;

use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\SystemeAcquisition;
use App\Entity\SeuilsSalle;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité Salle
 */
class SalleTest extends TestCase
{
    public function testSalleCreation(): void
    {
        $salle = new Salle();
        
        $this->assertNull($salle->getId());
        $this->assertNull($salle->getNomSalle());
    }

    public function testSetAndGetNomSalle(): void
    {
        $salle = new Salle();
        $salle->setNomSalle('A101');
        
        $this->assertEquals('A101', $salle->getNomSalle());
    }

    public function testSetAndGetNombreFenetre(): void
    {
        $salle = new Salle();
        $salle->setNombreFenetre(3);
        
        $this->assertEquals(3, $salle->getNombreFenetre());
    }

    public function testSetAndGetExposition(): void
    {
        $salle = new Salle();
        $salle->setExposition('Sud');
        
        $this->assertEquals('Sud', $salle->getExposition());
    }

    public function testSetAndGetEtage(): void
    {
        $salle = new Salle();
        $etage = new Etage();
        $salle->setEtage($etage);
        
        $this->assertEquals($etage, $salle->getEtage());
    }



    public function testSetAndGetDbname(): void
    {
        $salle = new Salle();
        $salle->setDbname('salle_a101');
        
        $this->assertEquals('salle_a101', $salle->getDbname());
    }

    public function testFluentInterface(): void
    {
        $salle = new Salle();
        $etage = new Etage();
        
        $result = $salle
            ->setNomSalle('B202')
            ->setNombreFenetre(2)
            ->setExposition('Nord')
            ->setEtage($etage)
            ->setDbname('salle_b202');
        
        $this->assertInstanceOf(Salle::class, $result);
        $this->assertEquals('B202', $salle->getNomSalle());
    }
}
