<?php

namespace App\Tests\Entity;

use App\Entity\Batiment;
use App\Entity\Etage;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité Batiment
 */
class BatimentTest extends TestCase
{
    public function testBatimentCreation(): void
    {
        $batiment = new Batiment();
        
        $this->assertNull($batiment->getId());
        $this->assertCount(0, $batiment->getEtages());
    }

    public function testSetAndGetNomBatiment(): void
    {
        $batiment = new Batiment();
        $batiment->setNomBatiment('Batiment A');
        
        $this->assertEquals('Batiment A', $batiment->getNomBatiment());
    }

    public function testSetAndGetNombreEtage(): void
    {
        $batiment = new Batiment();
        $batiment->setNombreEtage(5);
        
        $this->assertEquals(5, $batiment->getNombreEtage());
    }

    public function testSetAndGetNombreSalle(): void
    {
        $batiment = new Batiment();
        $batiment->setNombreSalle(20);
        
        $this->assertEquals(20, $batiment->getNombreSalle());
    }

    public function testSetAndGetAdresse(): void
    {
        $batiment = new Batiment();
        $batiment->setAdresse('123 Rue Test');
        
        $this->assertEquals('123 Rue Test', $batiment->getAdresse());
    }

    public function testSetAndGetVille(): void
    {
        $batiment = new Batiment();
        $batiment->setVille('Paris');
        
        $this->assertEquals('Paris', $batiment->getVille());
    }

    public function testSetAndGetCodePostal(): void
    {
        $batiment = new Batiment();
        $batiment->setCodePostal('75001');
        
        $this->assertEquals('75001', $batiment->getCodePostal());
    }

    public function testAddAndRemoveEtage(): void
    {
        $batiment = new Batiment();
        $etage = new Etage();
        
        $batiment->addEtage($etage);
        $this->assertCount(1, $batiment->getEtages());
        $this->assertTrue($batiment->getEtages()->contains($etage));
        $this->assertEquals($batiment, $etage->getBatiment());
        
        $batiment->removeEtage($etage);
        $this->assertCount(0, $batiment->getEtages());
        $this->assertFalse($batiment->getEtages()->contains($etage));
    }

    public function testFluentInterface(): void
    {
        $batiment = new Batiment();
        
        $result = $batiment
            ->setNomBatiment('Batiment B')
            ->setNombreEtage(3)
            ->setNombreSalle(15)
            ->setAdresse('456 Avenue Test')
            ->setVille('Lyon')
            ->setCodePostal('69001');
        
        $this->assertInstanceOf(Batiment::class, $result);
        $this->assertEquals('Batiment B', $batiment->getNomBatiment());
    }
}
