<?php
namespace App\Service\Capture;

/**
 * Data Transfer Object pour les captures de données (capteurs).
 */
class CaptureDTO
{
    public ?int $id;
    public ?string $nom;
    public $valeur;
    public ?string $description;
    public ?string $localisation;
    public ?string $nomSa;
    public \DateTimeInterface $dateCapture;

    /**
     * @param int|null $id
     * @param string|null $nom
     * @param mixed $valeur
     * @param \DateTimeInterface $dateCapture
     * @param string|null $localisation
     * @param string|null $description
     * @param string|null $nomSa
     */
    public function __construct(
        ?int $id,
        ?string $nom, 
        $valeur, 
        \DateTimeInterface $dateCapture, 
        ?string $localisation = null,
        ?string $description = null,
        ?string $nomSa = null
    ) {
        $this->id = $id;
        $this->nom = $nom;
        $this->valeur = $valeur;
        $this->dateCapture = $dateCapture;
        $this->localisation = $localisation;
        $this->description = $description;
        $this->nomSa = $nomSa;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function getValeur()
    {
        return $this->valeur;
    }

    public function getDateCapture(): \DateTimeInterface
    {
        return $this->dateCapture;
    }

}
