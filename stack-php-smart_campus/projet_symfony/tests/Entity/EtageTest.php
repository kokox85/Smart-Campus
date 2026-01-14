<?php

namespace App\Tests\Entity;

use App\Entity\Etage;
use App\Entity\Batiment;
use App\Entity\Salle;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité Etage
 */
class EtageTest extends TestCase
{
    public function testEtageCreation(): void
    {
        $etage = new Etage();
        
        $this->assertNull($etage->getId());
        $this->assertCount(0, $etage->getSalles());
    }

    public function testSetAndGetNumeroEtage(): void
    {
        $etage = new Etage();
        $etage->setNumeroEtage(2);
        
        $this->assertEquals(2, $etage->getNumeroEtage());
    }

    public function testSetAndGetNombreSalle(): void
    {
        $etage = new Etage();
        $etage->setNombreSalle(10);
        
        $this->assertEquals(10, $etage->getNombreSalle());
    }

    public function testSetAndGetBatiment(): void
    {
        $etage = new Etage();
        $batiment = new Batiment();
        $etage->setBatiment($batiment);
        
        $this->assertEquals($batiment, $etage->getBatiment());
    }

    public function testAddAndRemoveSalle(): void
    {
        $etage = new Etage();
        $salle = new Salle();
        
        $etage->addSalle($salle);
        $this->assertCount(1, $etage->getSalles());
        $this->assertTrue($etage->getSalles()->contains($salle));
        $this->assertEquals($etage, $salle->getEtage());
        
        $etage->removeSalle($salle);
        $this->assertCount(0, $etage->getSalles());
        $this->assertFalse($etage->getSalles()->contains($salle));
    }

    public function testFluentInterface(): void
    {
        $etage = new Etage();
        $batiment = new Batiment();
        
        $result = $etage
            ->setNumeroEtage(3)
            ->setNombreSalle(8)
            ->setBatiment($batiment);
        
        $this->assertInstanceOf(Etage::class, $result);
        $this->assertEquals(3, $etage->getNumeroEtage());
    }
}
