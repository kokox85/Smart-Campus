<?php

namespace App\Entity;

use App\Repository\SeuilsSalleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SeuilsSalleRepository::class)]
class SeuilsSalle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Température - Zone Optimale
    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: "La température minimale optimale est obligatoire")]
    #[Assert\Range(
        min: 0,
        max: 40,
        notInRangeMessage: "La température doit être entre {{ min }}°C et {{ max }}°C"
    )]
    private ?float $temperatureOptimaleMin = null;

    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: "La température maximale optimale est obligatoire")]
    #[Assert\Range(
        min: 0,
        max: 40,
        notInRangeMessage: "La température doit être entre {{ min }}°C et {{ max }}°C"
    )]
    #[Assert\GreaterThan(
        propertyPath: "temperatureOptimaleMin",
        message: "La température maximale doit être supérieure à la minimale"
    )]
    private ?float $temperatureOptimaleMax = null;

    // Humidité - Zone Optimale
    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: "L'humidité minimale optimale est obligatoire")]
    #[Assert\Range(
        min: 0,
        max: 100,
        notInRangeMessage: "L'humidité doit être entre {{ min }}% et {{ max }}%"
    )]
    private ?float $humiditeOptimaleMin = null;

    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: "L'humidité maximale optimale est obligatoire")]
    #[Assert\Range(
        min: 0,
        max: 100,
        notInRangeMessage: "L'humidité doit être entre {{ min }}% et {{ max }}%"
    )]
    #[Assert\GreaterThan(
        propertyPath: "humiditeOptimaleMin",
        message: "L'humidité maximale doit être supérieure à la minimale"
    )]
    private ?float $humiditeOptimaleMax = null;

    // CO2 - Zone Optimale
    #[ORM\Column(type: 'integer')]
    #[Assert\NotNull(message: "Le CO2 minimal optimal est obligatoire")]
    #[Assert\Range(
        min: 0,
        max: 5000,
        notInRangeMessage: "Le CO2 doit être entre {{ min }} ppm et {{ max }} ppm"
    )]
    private ?int $co2OptimalMin = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotNull(message: "Le CO2 maximal optimal est obligatoire")]
    #[Assert\Range(
        min: 0,
        max: 5000,
        notInRangeMessage: "Le CO2 doit être entre {{ min }} ppm et {{ max }} ppm"
    )]
    #[Assert\GreaterThan(
        propertyPath: "co2OptimalMin",
        message: "Le CO2 maximal doit être supérieur au minimal"
    )]
    private ?int $co2OptimalMax = null;

    // Getters et Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTemperatureOptimaleMin(): ?float
    {
        return $this->temperatureOptimaleMin;
    }

    public function setTemperatureOptimaleMin(?float $temperatureOptimaleMin): static
    {
        $this->temperatureOptimaleMin = $temperatureOptimaleMin;
        return $this;
    }

    public function getTemperatureOptimaleMax(): ?float
    {
        return $this->temperatureOptimaleMax;
    }

    public function setTemperatureOptimaleMax(?float $temperatureOptimaleMax): static
    {
        $this->temperatureOptimaleMax = $temperatureOptimaleMax;
        return $this;
    }

    public function getHumiditeOptimaleMin(): ?float
    {
        return $this->humiditeOptimaleMin;
    }

    public function setHumiditeOptimaleMin(?float $humiditeOptimaleMin): static
    {
        $this->humiditeOptimaleMin = $humiditeOptimaleMin;
        return $this;
    }

    public function getHumiditeOptimaleMax(): ?float
    {
        return $this->humiditeOptimaleMax;
    }

    public function setHumiditeOptimaleMax(?float $humiditeOptimaleMax): static
    {
        $this->humiditeOptimaleMax = $humiditeOptimaleMax;
        return $this;
    }

    public function getCo2OptimalMin(): ?int
    {
        return $this->co2OptimalMin;
    }

    public function setCo2OptimalMin(?int $co2OptimalMin): static
    {
        $this->co2OptimalMin = $co2OptimalMin;
        return $this;
    }

    public function getCo2OptimalMax(): ?int
    {
        return $this->co2OptimalMax;
    }

    public function setCo2OptimalMax(?int $co2OptimalMax): static
    {
        $this->co2OptimalMax = $co2OptimalMax;
        return $this;
    }

    // Méthodes de calcul automatique des seuils
    public function getTemperatureCritiqueMin(): float
    {
        return $this->temperatureOptimaleMin - 2;
    }

    public function getTemperatureCritiqueMax(): float
    {
        return $this->temperatureOptimaleMax + 2;
    }

    public function getHumiditeCritiqueMin(): float
    {
        return $this->humiditeOptimaleMin - 5;
    }

    public function getHumiditeCritiqueMax(): float
    {
        return $this->humiditeOptimaleMax + 5;
    }

    public function getCo2CritiqueMax(): int
    {
        return $this->co2OptimalMax + 500;
    }

    // Méthode pour obtenir tous les seuils calculés (pour la prévisualisation)
    public function getSeuilsCalcules(): array
    {
        return [
            'temperature' => [
                'critique_min' => $this->getTemperatureCritiqueMin(),
                'optimal_min' => $this->temperatureOptimaleMin,
                'optimal_max' => $this->temperatureOptimaleMax,
                'critique_max' => $this->getTemperatureCritiqueMax(),
            ],
            'humidite' => [
                'critique_min' => $this->getHumiditeCritiqueMin(),
                'optimal_min' => $this->humiditeOptimaleMin,
                'optimal_max' => $this->humiditeOptimaleMax,
                'critique_max' => $this->getHumiditeCritiqueMax(),
            ],
            'co2' => [
                'critique_min' => 0,
                'optimal_min' => $this->co2OptimalMin,
                'optimal_max' => $this->co2OptimalMax,
                'critique_max' => $this->getCo2CritiqueMax(),
            ],
        ];
    }
}
