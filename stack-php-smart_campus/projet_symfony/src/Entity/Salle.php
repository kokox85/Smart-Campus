<?php

namespace App\Entity;

use App\Repository\SalleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SalleRepository::class)]
class Salle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'nom_salle', length: 255)]
    private ?string $nomSalle = null;

    #[ORM\Column(name: 'nombre_fenetre')]
    private ?int $nombreFenetre = null;

    #[ORM\Column(length: 255)]
    private ?string $exposition = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $dbname = null;

    #[ORM\ManyToOne(targetEntity: Etage::class, inversedBy: 'salles')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Etage $etage = null;

    /**
     * @var Collection<int, SystemeAcquisition>
     */
    #[ORM\OneToMany(targetEntity: SystemeAcquisition::class, mappedBy: 'salle', cascade: ['persist', 'remove'])]
    private Collection $systemesAcquisition;

    /**
     * @var Collection<int, Demande>
     */
    #[ORM\OneToMany(targetEntity: Demande::class, mappedBy: 'salle', cascade: ['persist', 'remove'])]
    private Collection $demandes;

    /**
     * @var Collection<int, Donnees>
     */
    #[ORM\OneToMany(targetEntity: Donnees::class, mappedBy: 'salle', cascade: ['persist', 'remove'])]
    private Collection $donnees;

    /**
     * @var Collection<int, Alerte>
     */
    #[ORM\OneToMany(targetEntity: Alerte::class, mappedBy: 'salle')]
    private Collection $alertes;

    public function __construct()
    {
        $this->systemesAcquisition = new ArrayCollection();
        $this->demandes = new ArrayCollection();
        $this->donnees = new ArrayCollection();
        $this->alertes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomSalle(): ?string
    {
        return $this->nomSalle;
    }

    public function setNomSalle(string $nomSalle): static
    {
        $this->nomSalle = $nomSalle;

        return $this;
    }

    public function getNombreFenetre(): ?int
    {
        return $this->nombreFenetre;
    }

    public function setNombreFenetre(int $nombreFenetre): static
    {
        $this->nombreFenetre = $nombreFenetre;

        return $this;
    }

    public function getExposition(): ?string
    {
        return $this->exposition;
    }

    public function setExposition(string $exposition): static
    {
        $this->exposition = $exposition;

        return $this;
    }

    public function getDbname(): ?string
    {
        return $this->dbname;
    }

    public function setDbname(?string $dbname): static
    {
        $this->dbname = $dbname;

        return $this;
    }

    public function getEtage(): ?Etage
    {
        return $this->etage;
    }

    public function setEtage(?Etage $etage): static
    {
        $this->etage = $etage;

        return $this;
    }

    /**
     * @return Collection<int, SystemeAcquisition>
     */
    public function getSystemesAcquisition(): Collection
    {
        return $this->systemesAcquisition;
    }

    public function addSystemeAcquisition(SystemeAcquisition $systemeAcquisition): static
    {
        if (!$this->systemesAcquisition->contains($systemeAcquisition)) {
            $this->systemesAcquisition->add($systemeAcquisition);
            $systemeAcquisition->setSalle($this);
        }

        return $this;
    }

    public function removeSystemeAcquisition(SystemeAcquisition $systemeAcquisition): static
    {
        if ($this->systemesAcquisition->removeElement($systemeAcquisition)) {
            // set the owning side to null (unless already changed)
            if ($systemeAcquisition->getSalle() === $this) {
                $systemeAcquisition->setSalle(null);
            }
        }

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
            $demande->setSalle($this);
        }

        return $this;
    }

    public function removeDemande(Demande $demande): static
    {
        if ($this->demandes->removeElement($demande)) {
            // set the owning side to null (unless already changed)
            if ($demande->getSalle() === $this) {
                $demande->setSalle(null);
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
            $donnee->setSalle($this);
        }

        return $this;
    }

    public function removeDonnee(Donnees $donnee): static
    {
        if ($this->donnees->removeElement($donnee)) {
            // set the owning side to null (unless already changed)
            if ($donnee->getSalle() === $this) {
                $donnee->setSalle(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Alerte>
     */
    public function getAlertes(): Collection
    {
        return $this->alertes;
    }

    public function addAlerte(Alerte $alerte): static
    {
        if (!$this->alertes->contains($alerte)) {
            $this->alertes->add($alerte);
            $alerte->setSalle($this);
        }

        return $this;
    }

    public function removeAlerte(Alerte $alerte): static
    {
        if ($this->alertes->removeElement($alerte)) {
            // set the owning side to null (unless already changed)
            if ($alerte->getSalle() === $this) {
                $alerte->setSalle(null);
            }
        }

        return $this;
    }
}
