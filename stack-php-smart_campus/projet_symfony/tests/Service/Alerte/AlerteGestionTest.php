<?php

namespace App\Tests\Service\Alerte;

use App\Entity\Alerte;
use App\Entity\Salle;
use App\Entity\SeuilsSalle;
use App\Repository\AlerteRepository;
use App\Repository\SalleRepository;
use App\Repository\SeuilsSalleRepository;
use App\Service\Alerte\AlerteGestion;
use App\Service\Capture\Capture;
use App\Service\Capture\CaptureDTO;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Query;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour AlerteGestion
 */
class AlerteGestionTest extends TestCase
{
    private MockObject $alerteRepository;
    private MockObject $salleRepository;
    private MockObject $seuilsSalleRepository;
    private MockObject $capture;
    private MockObject $entityManager;
    private AlerteGestion $service;

    protected function setUp(): void
    {
        $this->alerteRepository = $this->createMock(AlerteRepository::class);
        $this->salleRepository = $this->createMock(SalleRepository::class);
        $this->seuilsSalleRepository = $this->createMock(SeuilsSalleRepository::class);
        $this->capture = $this->createMock(Capture::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $this->service = new AlerteGestion(
            $this->alerteRepository,
            $this->salleRepository,
            $this->seuilsSalleRepository,
            $this->capture,
            $this->entityManager
        );
    }

    private function createSeuilsParDefaut(): SeuilsSalle
    {
        // Les valeurs critiques sont calculées automatiquement depuis les valeurs optimales
        $seuils = new SeuilsSalle();
        $seuils->setTemperatureOptimaleMin(19.0);
        $seuils->setTemperatureOptimaleMax(21.0);
        $seuils->setHumiditeOptimaleMin(40.0);
        $seuils->setHumiditeOptimaleMax(60.0);
        $seuils->setCo2OptimalMin(400);
        $seuils->setCo2OptimalMax(1000);

        return $seuils;
    }

    private function createCaptureDTO(string $nom, float $valeur): CaptureDTO
    {
        return new CaptureDTO(
            null,
            $nom,
            $valeur,
            new \DateTime(),
            'D109'
        );
    }

    private function createSalleMock(): Salle
    {
        $salle = $this->createMock(Salle::class);
        $salle->method('getNomSalle')->willReturn('D109');
        $salle->method('getDbname')->willReturn('salle_d109');

        return $salle;
    }

    // ========== Tests d'analyse de température ==========

    public function testAnalyseTemperatureCritiqueBasse(): void
    {
        // Test via reflection pour accéder à analyserCapture
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('temp', 10.0); // < 16 = critique

        // On prépare le mock pour vérifier qu'une alerte serait créée
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository
            ->method('createQueryBuilder')
            ->willReturn($queryBuilder);

        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn(null);

        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->callback(function ($alerte) {
                return $alerte instanceof Alerte;
            }));

        // Utiliser reflection pour tester la méthode privée
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);

        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    public function testAnalyseTemperatureCritiqueHaute(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('temp', 30.0); // > 26 = critique

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn(null);

        $this->entityManager->expects($this->once())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    public function testAnalyseTemperatureModereBasse(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('temp', 17.0); // < 19 mais >= 16 = modéré

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn(null);

        $this->entityManager->expects($this->once())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    public function testAnalyseTemperatureOptimale(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('temp', 20.0); // Entre 19 et 21 = optimal

        // Pas d'alerte à créer
        $this->entityManager->expects($this->never())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    // ========== Tests d'analyse de CO2 ==========

    public function testAnalyseCo2Critique(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('co2', 2500.0); // > 2000 = critique

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn(null);

        $this->entityManager->expects($this->once())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    public function testAnalyseCo2Modere(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('co2', 1500.0); // > 1000 et <= 2000 = modéré

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn(null);

        $this->entityManager->expects($this->once())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    public function testAnalyseCo2Optimal(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('co2', 800.0); // <= 1000 = optimal

        $this->entityManager->expects($this->never())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    // ========== Tests d'analyse de l'humidité ==========

    public function testAnalyseHumiditeCritiqueBasse(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('hum', 20.0); // < 30 = critique

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn(null);

        $this->entityManager->expects($this->once())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    public function testAnalyseHumiditeCritiqueHaute(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('hum', 80.0); // > 70 = critique

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn(null);

        $this->entityManager->expects($this->once())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    public function testAnalyseHumiditeOptimale(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('hum', 50.0); // Entre 40 et 60 = optimal

        $this->entityManager->expects($this->never())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    // ========== Tests mise à jour d'alerte existante ==========

    public function testMiseAJourAlerteExistantePlusCritique(): void
    {
        $salle = $this->createSalleMock();
        $seuils = $this->createSeuilsParDefaut();
        $captureDTO = $this->createCaptureDTO('temp', 10.0); // critique

        $alerteExistante = $this->createMock(Alerte::class);
        $alerteExistante->method('getCriticite')->willReturn('modere');
        $alerteExistante->method('getValeur')->willReturn(17.0);

        $alerteExistante->expects($this->once())->method('setFromCaptureDTO');
        $alerteExistante->expects($this->once())->method('setCriticite')->with('critique');
        $alerteExistante->expects($this->once())->method('setTendance');

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->alerteRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getOneOrNullResult')->willReturn($alerteExistante);

        // Pas de persist car l'alerte existe déjà
        $this->entityManager->expects($this->never())->method('persist');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('analyserCapture');
        $method->setAccessible(true);
        $method->invoke($this->service, $captureDTO, $salle, $seuils);
    }

    // ========== Test createAlertes ==========

    public function testCreateAlertesSansSalles(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $query = $this->createMock(Query::class);

        $this->salleRepository
            ->method('createQueryBuilder')
            ->willReturn($queryBuilder);

        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);
        $query->method('getResult')->willReturn([]);

        $this->seuilsSalleRepository
            ->method('findOneBy')
            ->willReturn($this->createSeuilsParDefaut());

        // Pas de flush si pas de salles
        $this->entityManager->expects($this->once())->method('flush');

        $this->service->createAlertes();
    }
}
