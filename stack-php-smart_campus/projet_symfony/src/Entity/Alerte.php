<?php

namespace App\Entity;

use App\Repository\AlerteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AlerteRepository::class)]
class Alerte
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'alertes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Salle $salle = null;

    #[ORM\Column(length: 50)]
    private ?string $nomCapteur = null;

    #[ORM\Column]
    private ?float $valeur = null;

    #[ORM\Column(length: 50)]
    private ?string $criticite = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $dateCapture = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $tendance = null; // 'haut' ou 'bas'

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSalle(): ?Salle
    {
        return $this->salle;
    }

    public function setSalle(?Salle $salle): static
    {
        $this->salle = $salle;

        return $this;
    }

    public function getNomCapteur(): ?string
    {
        return $this->nomCapteur;
    }

    public function setNomCapteur(string $nomCapteur): static
    {
        $this->nomCapteur = $nomCapteur;

        return $this;
    }

    public function getValeur(): ?float
    {
        return $this->valeur;
    }

    public function setValeur(float $valeur): static
    {
        $this->valeur = $valeur;

        return $this;
    }

    public function getDateCapture(): ?\DateTimeInterface
    {
        return $this->dateCapture;
    }

    public function setDateCapture(\DateTimeInterface $dateCapture): static
    {
        $this->dateCapture = $dateCapture;

        return $this;
    }

    public function getCriticite(): ?string
    {
        return $this->criticite;
    }

    public function setCriticite(string $criticite): static
    {
        $this->criticite = $criticite;

        return $this;
    }

    public function getTendance(): ?string
    {
        return $this->tendance;
    }

    public function setTendance(?string $tendance): static
    {
        $this->tendance = $tendance;

        return $this;
    }

    /**
     * Méthode helper pour créer une alerte à partir d'un CaptureDTO
     */
    public function setFromCaptureDTO($captureDTO): static
    {
        $this->setNomCapteur($captureDTO->getNom());
        $this->setValeur((float) $captureDTO->getValeur());
        $this->setDateCapture($captureDTO->getDateCapture());

        return $this;
    }
}
