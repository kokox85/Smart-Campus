<?php

namespace App\Entity;

use App\Repository\SystemeAcquisitionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SystemeAcquisitionRepository::class)]
class SystemeAcquisition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date_creation = null;

    #[ORM\Column(length: 255)]
    private ?string $statut_maintenance = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $etat = null;

    #[ORM\ManyToOne(targetEntity: Salle::class, inversedBy: 'systemesAcquisition')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Salle $salle = null;

    /**
     * @var Collection<int, Demande>
     */
    #[ORM\OneToMany(targetEntity: Demande::class, mappedBy: 'systemeAcquisition', cascade: ['persist', 'remove'])]
    private Collection $demandes;

    /**
     * @var Collection<int, Donnees>
     */
    #[ORM\OneToMany(targetEntity: Donnees::class, mappedBy: 'systemeAcquisition', cascade: ['persist', 'remove'])]
    private Collection $donnees;

    public function __construct()
    {
        $this->demandes = new ArrayCollection();
        $this->donnees = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeInterface
    {
        return $this->date_creation;
    }

    public function setDateCreation(\DateTimeInterface $date_creation): static
    {
        $this->date_creation = $date_creation;

        return $this;
    }

    public function getStatutMaintenance(): ?string
    {
        return $this->statut_maintenance;
    }

    public function setStatutMaintenance(string $statut_maintenance): static
    {
        $this->statut_maintenance = $statut_maintenance;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): static
    {
        $this->etat = $etat;

        return $this;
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

    /**
     * @return Collection<int, Demande>
     */
    public function getDemandes(): Collection
    {
        return $this->demandes;
    }

    public function addDemande(Demande $demande): static
    {
        if (!$this->demandes->contains($demande)) {
            $this->demandes->add($demande);
            $demande->setSystemeAcquisition($this);
        }

        return $this;
    }

    public function removeDemande(Demande $demande): static
    {
        if ($this->demandes->removeElement($demande)) {
            // set the owning side to null (unless already changed)
            if ($demande->getSystemeAcquisition() === $this) {
                $demande->setSystemeAcquisition(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Donnees>
     */
    public function getDonnees(): Collection
    {
        return $this->donnees;
    }

    public function addDonnee(Donnees $donnee): static
    {
        if (!$this->donnees->contains($donnee)) {
            $this->donnees->add($donnee);
            $donnee->setSystemeAcquisition($this);
        }

        return $this;
    }

    public function removeDonnee(Donnees $donnee): static
    {
        if ($this->donnees->removeElement($donnee)) {
            // set the owning side to null (unless already changed)
            if ($donnee->getSystemeAcquisition() === $this) {
                $donnee->setSystemeAcquisition(null);
            }
        }

        return $this;
    }
}
