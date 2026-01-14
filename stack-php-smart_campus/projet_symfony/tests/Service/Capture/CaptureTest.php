<?php

namespace App\Tests\Service\Capture;

use App\Entity\Salle;
use App\Repository\SalleRepository;
use App\Service\Api\ApiClient;
use App\Service\Capture\Capture;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour Capture
 */
class CaptureTest extends TestCase
{
    private $api;
    private $salleRepository;
    private Capture $service;

    protected function setUp(): void
    {
        $this->api = $this->createMock(ApiClient::class);
        $this->salleRepository = $this->createMock(SalleRepository::class);
        
        $this->service = new Capture(
            $this->api,
            $this->salleRepository,
            'testuser',
            'testpass',
            []
        );
    }

    public function testGetCapturesThrowsExceptionWhenSalleNotFound(): void
    {
        $this->salleRepository->method('findOneBy')->willReturn(null);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Salle non trouvée : A101');

        $this->service->getCaptures('A101');
    }

    public function testGetCapturesReturnsEmptyArrayWhenNoDbname(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getDbname')->willReturn('');
        
        $this->salleRepository->method('findOneBy')->willReturn($salle);

        $result = $this->service->getCaptures('A101');

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetCapturesCallsApiWithCorrectHeaders(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getDbname')->willReturn('test_db');
        
        $this->salleRepository->method('findOneBy')->willReturn($salle);
        
        $this->api->expects($this->once())
            ->method('get')
            ->with('/captures', $this->callback(function($options) {
                return isset($options['headers']) 
                    && $options['headers']['dbname'] === 'test_db'
                    && $options['headers']['username'] === 'testuser';
            }))
            ->willReturn([]);

        $this->service->getCaptures('A101');
    }

    public function testGetLastThrowsExceptionWhenSalleNotFound(): void
    {
        $this->salleRepository->method('findOneBy')->willReturn(null);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Salle non trouvée : B202');

        $this->service->getLast('B202');
    }

    public function testGetLastReturnsEmptyArrayWhenNoDbname(): void
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getDbname')->willReturn('');
        
        $this->salleRepository->method('findOneBy')->willReturn($salle);

        $result = $this->service->getLast('A101');

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }
}
