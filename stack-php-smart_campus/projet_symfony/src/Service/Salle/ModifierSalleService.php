<?php

namespace App\Service\Salle;

use App\Entity\Salle;
use App\Repository\SalleRepository;
use App\Repository\EtageRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service pour gérer la logique métier de modification des salles
 */
class ModifierSalleService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SalleRepository $salleRepository,
        private readonly EtageRepository $etageRepository
    ) {
    }

    /**
     * Récupère une salle par son nom
     */
    public function getSalleByNom(string $nomSalle): ?Salle
    {
        return $this->salleRepository->findOneBy(['nomSalle' => $nomSalle]);
    }

    /**
     * Modifie les informations d'une salle.
     *
     * @param Salle $salle La salle à modifier
     * @param array $data Les nouvelles données
     * @return array{success: bool, message: string, nouveauNom: ?string} Résultat de la modification
     */
    public function modifierSalle(Salle $salle, array $data): array
    {
        $nouveauNom = strtoupper($data['nom_salle']);
        $numeroEtage = (int) $data['etage'];
        $nbFenetres = $data['nb_fenetres'];
        $exposition = $data['exposition'];

        // Récupérer l'étage
        $etage = $this->etageRepository->findOneBy(['numero_etage' => $numeroEtage]);

        if (!$etage) {
            return [
                'success' => false,
                'message' => 'L\'étage ' . $numeroEtage . ' n\'existe pas.',
                'nouveauNom' => null
            ];
        }

        // Vérifier si le nom est déjà utilisé par une autre salle
        $salleExistante = $this->salleRepository->findOneBy(['nomSalle' => $nouveauNom]);

        if ($salleExistante && $salleExistante->getId() !== $salle->getId()) {
            return [
                'success' => false,
                'message' => 'Ce nom de salle est déjà utilisé !',
                'nouveauNom' => null
            ];
        }

        // Mettre à jour la salle
        $salle->setNomSalle($nouveauNom);
        $salle->setEtage($etage);
        $salle->setNombreFenetre($nbFenetres);
        $salle->setExposition($exposition);

        $this->em->flush();

        return [
            'success' => true,
            'message' => 'Salle modifiée avec succès !',
            'nouveauNom' => $nouveauNom
        ];
    }

    /**
     * Prépare les données pour l'affichage du formulaire
     */
    public function prepareModificationData(Salle $salle): array
    {
        return [
            'salle' => $salle,
            'etages' => $this->etageRepository->findAll(),
        ];
    }
}
