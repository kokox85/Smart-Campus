<?php

namespace App\Tests\Service\Alerte;

use App\Repository\AlerteRepository;
use App\Service\Alerte\AlerteFilterService;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests unitaires pour AlerteFilterService
 */
class AlerteFilterServiceTest extends TestCase
{
    private AlerteFilterService $service;
    private AlerteRepository $alerteRepository;

    protected function setUp(): void
    {
        $this->alerteRepository = $this->createMock(AlerteRepository::class);
        $this->service = new AlerteFilterService($this->alerteRepository);
    }

    // =============================================
    // Tests pour extractFilters
    // =============================================

    /**
     * Test : extractFilters extrait correctement tous les filtres
     */
    public function testExtractFiltersReturnsAllFilterKeys(): void
    {
        $request = new Request([
            'type_alerte' => 'temperature',
            'batiment' => '1',
            'salle' => '5',
            'gravite' => 'Critique',
            'date' => '2026-01-15',
        ]);

        $filters = $this->service->extractFilters($request);

        $this->assertArrayHasKey('type_alerte', $filters);
        $this->assertArrayHasKey('batiment', $filters);
        $this->assertArrayHasKey('salle', $filters);
        $this->assertArrayHasKey('gravite', $filters);
        $this->assertArrayHasKey('date', $filters);
        
        $this->assertEquals('temperature', $filters['type_alerte']);
        $this->assertEquals('1', $filters['batiment']);
        $this->assertEquals('5', $filters['salle']);
        $this->assertEquals('Critique', $filters['gravite']);
        $this->assertEquals('2026-01-15', $filters['date']);
    }

    /**
     * Test : extractFilters retourne null pour les filtres manquants
     */
    public function testExtractFiltersReturnsNullForMissingFilters(): void
    {
        $request = new Request([]);

        $filters = $this->service->extractFilters($request);

        $this->assertNull($filters['type_alerte']);
        $this->assertNull($filters['batiment']);
        $this->assertNull($filters['salle']);
        $this->assertNull($filters['gravite']);
        $this->assertNull($filters['date']);
    }

    /**
     * Test : extractFilters avec seulement certains filtres
     */
    public function testExtractFiltersWithPartialFilters(): void
    {
        $request = new Request([
            'gravite' => 'Moyen',
            'batiment' => '2',
        ]);

        $filters = $this->service->extractFilters($request);

        $this->assertEquals('Moyen', $filters['gravite']);
        $this->assertEquals('2', $filters['batiment']);
        $this->assertNull($filters['type_alerte']);
        $this->assertNull($filters['salle']);
        $this->assertNull($filters['date']);
    }

    // =============================================
    // Tests pour getFilteredAlertes
    // =============================================

    /**
     * Test : getFilteredAlertes crée un QueryBuilder avec les bons joins
     */
    public function testGetFilteredAlertesCreatesQueryBuilder(): void
    {
        $queryBuilder = $this->createMockQueryBuilder();
        
        $this->alerteRepository->expects($this->once())
            ->method('createQueryBuilder')
            ->with('a')
            ->willReturn($queryBuilder);

        $request = new Request([]);
        
        $result = $this->service->getFilteredAlertes($request);
        
        $this->assertIsArray($result);
    }

    /**
     * Test : extractFilters fonctionne avec tous les types de filtres
     */
    public function testFilteringWithAllParameters(): void
    {
        $request = new Request([
            'type_alerte' => 'co2',
            'batiment' => '2',
            'salle' => '10',
            'gravite' => 'Moyen',
            'date' => '2026-01-10',
        ]);

        $filters = $this->service->extractFilters($request);

        $this->assertEquals('co2', $filters['type_alerte']);
        $this->assertEquals('2', $filters['batiment']);
        $this->assertEquals('10', $filters['salle']);
        $this->assertEquals('Moyen', $filters['gravite']);
        $this->assertEquals('2026-01-10', $filters['date']);
    }

    // =============================================
    // Helper Methods
    // =============================================

    private function createMockQueryBuilder(): QueryBuilder
    {
        $query = $this->createMock(\Doctrine\ORM\Query::class);
        $query->method('getResult')->willReturn([]);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('leftJoin')->willReturnSelf();
        $queryBuilder->method('addSelect')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('addOrderBy')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);

        return $queryBuilder;
    }
}
