<?php

namespace App\Service\DonneesSalle;

use App\Entity\SeuilsSalle;

/**
 * Service pour traiter et normaliser les données de capteurs
 */
class DonneesProcessingService
{
    private DonneesStatutCalculator $statutCalculator;

    public function __construct(DonneesStatutCalculator $statutCalculator)
    {
        $this->statutCalculator = $statutCalculator;
    }

    /**
     * Normalise les noms de capteurs
     */
    public function normaliserNomCapteur(string $nomRaw): string
    {
        $nomRaw = strtolower($nomRaw);

        if (in_array($nomRaw, ['temp', 't', 'temperature'])) {
            return 'temperature';
        }

        if (in_array($nomRaw, ['hum', 'h', 'humidite', 'humidity'])) {
            return 'humidite';
        }

        if ($nomRaw === 'co2') {
            return 'co2';
        }

        return $nomRaw;
    }

    /**
     * Vérifie si un type de donnée doit être ignoré
     */
    public function doitIgnorer(string $nomNormalise): bool
    {
        return in_array($nomNormalise, ['occupation', 'lumière', 'lumiere']);
    }

    /**
     * Traite les données brutes et ajoute les statuts et pourcentages.
     *
     * @param array $donnees Liste des DTOs de capture
     * @param SeuilsSalle|null $seuils Configuration des seuils
     * @return array Données traitées et triées
     */
    public function traiterDonnees(array $donnees, ?SeuilsSalle $seuils = null): array
    {
        if (empty($donnees)) {
            return [];
        }

        // Trier par date (plus récentes d'abord)
        usort($donnees, function($a, $b) {
            return $b->getDateCapture() <=> $a->getDateCapture();
        });

        $donneesTraitees = [];
        $typesTraites = [];

        foreach ($donnees as $donnee) {
            $nomRaw = (string) $donnee->getNom();
            $nomNormalise = $this->normaliserNomCapteur($nomRaw);

            // Ignorer types non pertinents
            if ($this->doitIgnorer($nomNormalise)) {
                continue;
            }

            // Ne garder qu'une lecture par type (la plus récente)
            if (in_array($nomNormalise, $typesTraites)) {
                continue;
            }

            $valRaw = $donnee->getValeur();
            $valFloat = is_numeric($valRaw) ? (float) $valRaw : 0.0;

            $resultat = $this->statutCalculator->calculerPourcentageEtStatut($nomNormalise, $valFloat, $seuils);

            $donneesTraitees[] = [
                'donnee' => [
                    'nom' => $nomNormalise,
                    'valeur' => $valRaw,
                    'dateCapture' => $donnee->getDateCapture(),
                ],
                'pourcentage' => $resultat['pourcentage'],
                'statutClasse' => $resultat['statutClasse'],
                'statutLabel' => $resultat['statutLabel'],
                'labelIdeal' => $resultat['labelIdeal'],
            ];

            $typesTraites[] = $nomNormalise;
        }

        return $this->trierParOrdreAffichage($donneesTraitees);
    }

    /**
     * Trie les données dans l'ordre d'affichage souhaité
     */
    private function trierParOrdreAffichage(array $donnees): array
    {
        if (empty($donnees)) {
            return [];
        }

        $ordre = ['temperature', 'humidite', 'co2'];
        $donneesTriees = [];

        foreach ($ordre as $nomType) {
            foreach ($donnees as $k => $entry) {
                $entryNom = null;
                if (is_array($entry['donnee'])) {
                    $entryNom = strtolower((string) ($entry['donnee']['nom'] ?? ''));
                } elseif (is_object($entry['donnee']) && method_exists($entry['donnee'], 'getNom')) {
                    $entryNom = strtolower((string) $entry['donnee']->getNom());
                }

                if ($entryNom === $nomType) {
                    $donneesTriees[] = $entry;
                    unset($donnees[$k]);
                }
            }
        }

        // Ajouter les autres types à la fin
        foreach ($donnees as $entry) {
            $donneesTriees[] = $entry;
        }

        return $donneesTriees;
    }
}
