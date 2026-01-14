<?php

namespace App\Tests\Service\SystemeAcquisition;

use App\Entity\SystemeAcquisition;
use App\Repository\SystemeAcquisitionRepository;
use App\Service\SystemeAcquisition\SystemeAcquisitionManager;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour SystemeAcquisitionManager
 */
class SystemeAcquisitionManagerTest extends TestCase
{
    private SystemeAcquisitionManager $manager;
    private EntityManagerInterface $entityManager;
    private SystemeAcquisitionRepository $repository;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->repository = $this->createMock(SystemeAcquisitionRepository::class);
        
        $this->entityManager->method('getRepository')
            ->with(SystemeAcquisition::class)
            ->willReturn($this->repository);
        
        $this->manager = new SystemeAcquisitionManager($this->entityManager);
    }

    // =============================================
    // Tests pour createSystemesAcquisition
    // =============================================

    /**
     * Test : Création d'un seul SA réussie
     */
    public function testCreateSingleSaSuccess(): void
    {
        $this->entityManager->expects($this->once())->method('persist');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->manager->createSystemesAcquisition(1);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Un nouveau SA', $result['message']);
    }

    /**
     * Test : Création de plusieurs SA réussie
     */
    public function testCreateMultipleSaSuccess(): void
    {
        $this->entityManager->expects($this->exactly(5))->method('persist');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->manager->createSystemesAcquisition(5);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('5 nouveaux SA', $result['message']);
    }

    /**
     * Test : Échec si quantité < 1
     */
    public function testCreateSaFailsWithZeroQuantity(): void
    {
        $this->entityManager->expects($this->never())->method('persist');
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->manager->createSystemesAcquisition(0);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('entre 1 et 100', $result['message']);
    }

    /**
     * Test : Échec si quantité négative
     */
    public function testCreateSaFailsWithNegativeQuantity(): void
    {
        $this->entityManager->expects($this->never())->method('persist');

        $result = $this->manager->createSystemesAcquisition(-5);

        $this->assertFalse($result['success']);
    }

    /**
     * Test : Échec si quantité > 100
     */
    public function testCreateSaFailsWithTooLargeQuantity(): void
    {
        $this->entityManager->expects($this->never())->method('persist');

        $result = $this->manager->createSystemesAcquisition(101);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('entre 1 et 100', $result['message']);
    }

    /**
     * Test : Quantité maximale (100) est acceptée
     */
    public function testCreateSaAcceptsMaxQuantity(): void
    {
        $this->entityManager->expects($this->exactly(100))->method('persist');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->manager->createSystemesAcquisition(100);

        $this->assertTrue($result['success']);
    }

    // =============================================
    // Tests pour changeEtat
    // =============================================

    /**
     * Test : Changement d'état vers état valide
     */
    public function testChangeEtatToValidState(): void
    {
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->expects($this->once())->method('setEtat')->with('installé-opérationnel');
        
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->manager->changeEtat($sa, 'installé-opérationnel');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('succès', $result['message']);
    }

    /**
     * Test : Tous les états valides sont acceptés
     */
    public function testChangeEtatAcceptsAllValidStates(): void
    {
        $validStates = [
            'installé-opérationnel',
            'installé-hs',
            'stock-disponible',
            'stock-hs',
            'à-installer',
            'à-désinstaller',
        ];

        foreach ($validStates as $etat) {
            $sa = $this->createMock(SystemeAcquisition::class);
            $sa->expects($this->once())->method('setEtat')->with($etat);
            
            $result = $this->manager->changeEtat($sa, $etat);
            
            $this->assertTrue($result['success'], "L'état '$etat' devrait être accepté");
        }
    }

    /**
     * Test : Changement d'état vers état invalide échoue
     */
    public function testChangeEtatToInvalidStateFails(): void
    {
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->expects($this->never())->method('setEtat');
        
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->manager->changeEtat($sa, 'état-invalide');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('État invalide', $result['message']);
    }

    /**
     * Test : État vide est refusé
     */
    public function testChangeEtatRejectsEmptyState(): void
    {
        $sa = $this->createMock(SystemeAcquisition::class);
        $sa->expects($this->never())->method('setEtat');

        $result = $this->manager->changeEtat($sa, '');

        $this->assertFalse($result['success']);
    }

    // =============================================
    // Tests pour getters
    // =============================================

    /**
     * Test : getAllSystemesAcquisition retourne tous les SA
     */
    public function testGetAllSystemesAcquisition(): void
    {
        $sa1 = $this->createMock(SystemeAcquisition::class);
        $sa2 = $this->createMock(SystemeAcquisition::class);
        
        $this->repository->method('findAll')->willReturn([$sa1, $sa2]);

        $result = $this->manager->getAllSystemesAcquisition();

        $this->assertCount(2, $result);
    }

    /**
     * Test : getSystemeAcquisitionById retourne le bon SA
     */
    public function testGetSystemeAcquisitionById(): void
    {
        $sa = $this->createMock(SystemeAcquisition::class);
        
        $this->repository->method('find')->with(42)->willReturn($sa);

        $result = $this->manager->getSystemeAcquisitionById(42);

        $this->assertSame($sa, $result);
    }

    /**
     * Test : getSystemeAcquisitionById retourne null si non trouvé
     */
    public function testGetSystemeAcquisitionByIdReturnsNullIfNotFound(): void
    {
        $this->repository->method('find')->with(999)->willReturn(null);

        $result = $this->manager->getSystemeAcquisitionById(999);

        $this->assertNull($result);
    }

    /**
     * Test : getSystemesAcquisitionByEtat filtre par état
     */
    public function testGetSystemesAcquisitionByEtat(): void
    {
        $sa1 = $this->createMock(SystemeAcquisition::class);
        $sa2 = $this->createMock(SystemeAcquisition::class);
        
        $this->repository->method('findBy')
            ->with(['etat' => 'stock-disponible'])
            ->willReturn([$sa1, $sa2]);

        $result = $this->manager->getSystemesAcquisitionByEtat('stock-disponible');

        $this->assertCount(2, $result);
    }
}
