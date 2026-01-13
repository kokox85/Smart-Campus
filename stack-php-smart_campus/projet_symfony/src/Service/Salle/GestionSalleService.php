<?php

namespace App\Service\Salle;

use App\Entity\Salle;
use App\Entity\Etage;
use App\Repository\SalleRepository;
use App\Repository\EtageRepository;
use App\Repository\BatimentRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service pour gérer la logique métier de gestion des salles
 */
class GestionSalleService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SalleRepository $salleRepository,
        private readonly EtageRepository $etageRepository,
        private readonly BatimentRepository $batimentRepository
    ) {
    }

    /**
     * Crée une nouvelle salle avec les paramètres fournis.
     *
     * @param string $nomSalle Nom de la salle
     * @param int $etageId ID de l'étage
     * @param int $nbFenetres Nombre de fenêtres
     * @param string $exposition Exposition (Nord, Sud, etc.)
     * @return array{success: bool, message: string} Résultat de la création
     */
    public function createSalle(string $nomSalle, int $etageId, int $nbFenetres, string $exposition): array
    {
        // Validation des champs
        if (empty($nomSalle) || empty($exposition)) {
            return [
                'success' => false,
                'message' => 'Tous les champs sont requis.'
            ];
        }

        // Récupérer l'étage
        $etage = $this->etageRepository->find($etageId);
        if (!$etage) {
            return [
                'success' => false,
                'message' => 'L\'étage sélectionné n\'existe pas.'
            ];
        }

        // Vérifier si une salle avec ce nom existe déjà
        $salleExistante = $this->salleRepository->findOneBy(['nomSalle' => $nomSalle]);
        if ($salleExistante) {
            return [
                'success' => false,
                'message' => 'Une salle nommée "' . $nomSalle . '" existe déjà.'
            ];
        }

        // Créer la nouvelle salle
        $salle = new Salle();
        $salle->setNomSalle($nomSalle);
        $salle->setEtage($etage);
        $salle->setNombreFenetre($nbFenetres);
        $salle->setExposition($exposition);

        $this->em->persist($salle);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'La salle "' . $nomSalle . '" a été ajoutée avec succès !'
        ];
    }

    /**
     * Prépare les données pour l'affichage de la page de gestion des salles.
     *
     * @return array<string, mixed> Données pour la vue
     */
    public function prepareGestionData(): array
    {
        $salles = $this->salleRepository->findAll();
        $batiments = $this->batimentRepository->findAll();

        // Préparer les données des étages pour le JavaScript
        $etagesParBatiment = [];
        foreach ($batiments as $batiment) {
            $etagesParBatiment[$batiment->getId()] = [];
            foreach ($batiment->getEtages() as $etage) {
                $etagesParBatiment[$batiment->getId()][] = [
                    'id' => $etage->getId(),
                    'numero' => $etage->getNumeroEtage()
                ];
            }
        }

        return [
            'salles' => $salles,
            'batiments' => $batiments,
            'etages_json' => json_encode($etagesParBatiment),
        ];
    }
}
