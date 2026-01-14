<?php

namespace App\Tests\Entity;

use App\Entity\SystemeAcquisition;
use App\Entity\Salle;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité SystemeAcquisition
 */
class SystemeAcquisitionTest extends TestCase
{
    public function testSystemeAcquisitionCreation(): void
    {
        $sa = new SystemeAcquisition();
        
        $this->assertNull($sa->getId());
        $this->assertNull($sa->getEtat());
    }

    public function testSetAndGetEtat(): void
    {
        $sa = new SystemeAcquisition();
        $sa->setEtat('stock-disponible');
        
        $this->assertEquals('stock-disponible', $sa->getEtat());
    }

    public function testSetAndGetDateCreation(): void
    {
        $sa = new SystemeAcquisition();
        $date = new \DateTime('2026-01-14');
        $sa->setDateCreation($date);
        
        $this->assertEquals($date, $sa->getDateCreation());
    }

    public function testSetAndGetSalle(): void
    {
        $sa = new SystemeAcquisition();
        $salle = new Salle();
        $sa->setSalle($salle);
        
        $this->assertEquals($salle, $sa->getSalle());
    }

    public function testSalleCanBeNull(): void
    {
        $sa = new SystemeAcquisition();
        $sa->setSalle(null);
        
        $this->assertNull($sa->getSalle());
    }

    public function testSetAndGetNomSa(): void
    {
        $sa = new SystemeAcquisition();
        $sa->setNomSa('SA-2024-001');
        
        $this->assertEquals('SA-2024-001', $sa->getNomSa());
    }

    public function testFluentInterface(): void
    {
        $sa = new SystemeAcquisition();
        $date = new \DateTime();
        $salle = new Salle();
        
        $result = $sa
            ->setNomSa('SA-2024-002')
            ->setEtat('installé-opérationnel')
            ->setDateCreation($date)
            ->setSalle($salle);
        
        $this->assertInstanceOf(SystemeAcquisition::class, $result);
        $this->assertEquals('SA-2024-002', $sa->getNomSa());
    }
}
