<?php

namespace App\Tests\Service\SystemeAcquisition;

use App\Entity\SystemeAcquisition;
use App\Service\SystemeAcquisition\SystemeAcquisitionManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

class SystemeAcquisitionManagerTest extends TestCase
{
    private $entityManager;
    private $manager;

    protected function setUp(): void
    {
        // Mock de l'EntityManager
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->manager = new SystemeAcquisitionManager($this->entityManager);
    }

    public function testCreateSystemesAcquisitionSuccess(): void
    {
        // Test avec une quantité valide
        $result = $this->manager->createSystemesAcquisition(5);

        $this->assertTrue($result['success']);
        $this->assertEquals('5 nouveaux SA ont été ajoutés au stock.', $result['message']);
    }

    public function testCreateSystemesAcquisitionSingle(): void
    {
        // Test avec 1 SA
        $result = $this->manager->createSystemesAcquisition(1);

        $this->assertTrue($result['success']);
        $this->assertEquals('Un nouveau SA a été ajouté au stock.', $result['message']);
    }

    public function testCreateSystemesAcquisitionInvalidQuantityTooLow(): void
    {
        // Test avec quantité invalide (trop basse)
        $result = $this->manager->createSystemesAcquisition(0);

        $this->assertFalse($result['success']);
        $this->assertEquals('La quantité doit être entre 1 et 100.', $result['message']);
    }

    public function testCreateSystemesAcquisitionInvalidQuantityTooHigh(): void
    {
        // Test avec quantité invalide (trop haute)
        $result = $this->manager->createSystemesAcquisition(150);

        $this->assertFalse($result['success']);
        $this->assertEquals('La quantité doit être entre 1 et 100.', $result['message']);
    }

    public function testChangeEtatSuccess(): void
    {
        // Mock du SA
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->expects($this->once())
            ->method('setEtat')
            ->with('stock-disponible');

        $this->entityManager->expects($this->once())
            ->method('flush');

        $result = $this->manager->changeEtat($sa, 'stock-disponible');

        $this->assertTrue($result['success']);
        $this->assertEquals('État mis à jour avec succès.', $result['message']);
    }

    public function testChangeEtatInvalid(): void
    {
        // Mock du SA
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->expects($this->never())
            ->method('setEtat');

        $result = $this->manager->changeEtat($sa, 'etat-invalide');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('État invalide', $result['message']);
    }

    public function testGetStatistics(): void
    {
        // Mock du repository
        $repository = $this->createMock(EntityRepository::class);
        
        // Créer des SA de test
        $sa1 = new SystemeAcquisition();
        $sa1->setEtat('stock-disponible');
        $sa1->setDateCreation(new \DateTime());
        
        $sa2 = new SystemeAcquisition();
        $sa2->setEtat('stock-disponible');
        $sa2->setDateCreation(new \DateTime());
        
        $sa3 = new SystemeAcquisition();
        $sa3->setEtat('installé-opérationnel');
        $sa3->setDateCreation(new \DateTime());

        $repository->expects($this->once())
            ->method('findAll')
            ->willReturn([$sa1, $sa2, $sa3]);

        $this->entityManager->expects($this->once())
            ->method('getRepository')
            ->with(SystemeAcquisition::class)
            ->willReturn($repository);

        $stats = $this->manager->getStatistics();

        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(2, $stats['stock-disponible']);
        $this->assertEquals(1, $stats['installé-opérationnel']);
        $this->assertEquals(0, $stats['stock-hs']);
    }
}
