<?php

namespace App\Service\Alerte;

use App\Entity\Alerte;
use App\Repository\AlerteRepository;
use App\Repository\SalleRepository;
use App\Repository\SeuilsSalleRepository;
use App\Service\Capture\Capture;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Contracts\Cache\ItemInterface;

class AlerteGestion 
{
    private const CACHE_KEY = 'derniere_creation_alertes';
    // Synchronisé avec l'API
    private const INTERVAL_MINUTES = 6; 

    public function __construct(
        private AlerteRepository $alerteRepository,
        private SalleRepository $salleRepository,
        private SeuilsSalleRepository $seuilsSalleRepository,
        private Capture $capture,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Crée des alertes seulement si la dernière création date de plus de X minutes
     */
    public function createAlertesIfNeeded(): void
    {
        $cache = new FilesystemAdapter();
        
        $derniereMaj = $cache->get(self::CACHE_KEY, function (ItemInterface $item) {
            $item->expiresAfter(self::INTERVAL_MINUTES * 60);
            
            // Créer les alertes
            $this->createAlertes();
            
            return new \DateTime();
        });
    }

    /**
     * Crée des alertes pour toutes les salles dont les valeurs dépassent les seuils
     */
    public function createAlertes(): void
    {
        // Récupérer toutes les salles avec un dbname non null
        $salles = $this->salleRepository->createQueryBuilder('s')
            ->where('s.dbname IS NOT NULL')
            ->andWhere('s.dbname != :empty')
            ->setParameter('empty', '')
            ->getQuery()
            ->getResult();

        // Récupérer les seuils configurés (ou utiliser les seuils par défaut)
        $seuils = $this->seuilsSalleRepository->findOneBy([]) ?? $this->creerSeuilsParDefaut();

        foreach ($salles as $salle) {
            $this->verifierEtCreerAlertes($salle, $seuils);
        }

        $this->entityManager->flush();
    }

    /**
     * Vérifie les captures d'une salle et crée des alertes si nécessaire.
     *
     * @param \App\Entity\Salle $salle La salle à vérifier
     * @param \App\Entity\SeuilsSalle $seuils Les seuils configurés
     */
    private function verifierEtCreerAlertes($salle, $seuils): void
    {
        // Récupérer la dernière capture pour cette salle
        $captures = $this->capture->getLast($salle->getNomSalle());

        if (empty($captures)) {
            return;
        }

        foreach ($captures as $captureDTO) {
            $this->analyserCapture($captureDTO, $salle, $seuils);
        }
    }

    /**
     * Analyse une capture et crée une alerte si dépassement de seuil
     */
    private function analyserCapture($captureDTO, $salle, $seuils): void
    {
        $nom = strtolower($captureDTO->getNom());
        $valeur = $captureDTO->getValeur();

        $criticite = null;
        $tendance = null;

        // Vérifier température
        if ($nom === 'temp') {
            if ($valeur < $seuils->getTemperatureCritiqueMin()) {
                $criticite = 'critique';
                $tendance = 'bas';
            } elseif ($valeur > $seuils->getTemperatureCritiqueMax()) {
                $criticite = 'critique';
                $tendance = 'haut';
            } elseif ($valeur < $seuils->getTemperatureOptimaleMin()) {
                $criticite = 'modere';
                $tendance = 'bas';
            } elseif ($valeur > $seuils->getTemperatureOptimaleMax()) {
                $criticite = 'modere';
                $tendance = 'haut';
            }
        }

        // Vérifier CO2
        if ($nom === 'co2') {
            if ($valeur > $seuils->getCo2CritiqueMax()) {
                $criticite = 'critique';
                $tendance = 'haut';
            } elseif ($valeur > $seuils->getCo2OptimalMax()) {
                $criticite = 'modere';
                $tendance = 'haut';
            }
        }

        // Vérifier humidité
        if ($nom === 'hum') {
            if ($valeur < $seuils->getHumiditeCritiqueMin()) {
                $criticite = 'critique';
                $tendance = 'bas';
            } elseif ($valeur > $seuils->getHumiditeCritiqueMax()) {
                $criticite = 'critique';
                $tendance = 'haut';
            } elseif ($valeur < $seuils->getHumiditeOptimaleMin()) {
                $criticite = 'modere';
                $tendance = 'bas';
            } elseif ($valeur > $seuils->getHumiditeOptimaleMax()) {
                $criticite = 'modere';
                $tendance = 'haut';
            }
        }

        // Créer l'alerte si dépassement détecté
        if ($criticite !== null) {
            $this->creerAlerte($salle, $captureDTO, $criticite, $tendance);
        }
    }

    /**
     * Crée ou met à jour une alerte
     */
    private function creerAlerte($salle, $captureDTO, string $criticite, ?string $tendance = null): void
    {
        // Chercher une alerte existante pour cette salle + ce capteur (peu importe la criticité ou la date)
        $alerteExistante = $this->alerteRepository->createQueryBuilder('a')
            ->where('a.salle = :salle')
            ->andWhere('a.nomCapteur = :nom')
            ->setParameter('salle', $salle)
            ->setParameter('nom', $captureDTO->getNom())
            ->orderBy('a.dateCapture', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($alerteExistante) {
            // Alerte existe déjà
            $criticiteOrdre = ['modere' => 1, 'critique' => 2];
            $nouvelleCriticiteNiveau = $criticiteOrdre[$criticite] ?? 0;
            $ancienneCriticiteNiveau = $criticiteOrdre[$alerteExistante->getCriticite()] ?? 0;

            // Si la nouvelle valeur est plus critique ou différente, mettre à jour
            if ($nouvelleCriticiteNiveau > $ancienneCriticiteNiveau || 
                $alerteExistante->getValeur() != $captureDTO->getValeur()) {
                
                $alerteExistante->setFromCaptureDTO($captureDTO);
                $alerteExistante->setCriticite($criticite);
                $alerteExistante->setTendance($tendance);
                // Pas besoin de persist car l'entité est déjà managée par Doctrine
            }
            // Sinon on ne fait rien (alerte identique déjà présente)
            return;
        }

        // Pas d'alerte existante, on en crée une nouvelle
        $alerte = new Alerte();
        $alerte->setSalle($salle);
        $alerte->setFromCaptureDTO($captureDTO);
        $alerte->setCriticite($criticite);
        $alerte->setTendance($tendance);
        $this->entityManager->persist($alerte);
    }

    /**
     * Crée un objet de seuils par défaut si aucun n'existe en base
     */
    private function creerSeuilsParDefaut(): object
    {
        return new class {
            public function getTemperatureOptimaleMin(): float { return 19.0; }
            public function getTemperatureOptimaleMax(): float { return 21.0; }
            public function getTemperatureCritiqueMin(): float { return 16.0; }
            public function getTemperatureCritiqueMax(): float { return 26.0; }
            public function getHumiditeOptimaleMin(): float { return 40.0; }
            public function getHumiditeOptimaleMax(): float { return 60.0; }
            public function getHumiditeCritiqueMin(): float { return 30.0; }
            public function getHumiditeCritiqueMax(): float { return 70.0; }
            public function getCo2OptimalMin(): int { return 400; }
            public function getCo2OptimalMax(): int { return 1000; }
            public function getCo2CritiqueMax(): int { return 2000; }
        };
    }
}