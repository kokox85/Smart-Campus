<?php

namespace App\Service\DonneesSalle;

use App\Service\Capture\CaptureDTO;

/**
 * Service pour normaliser et traiter les données de capteurs
 */
class DonneesNormalizationService
{
    private DonneesAnalysisService $analysisService;

    public function __construct(DonneesAnalysisService $analysisService)
    {
        $this->analysisService = $analysisService;
    }

    /**
     * Normalise un nom de capteur brut.
     *
     * @param string $nomRaw Nom brut (ex: 'temp', 'h')
     * @return string Nom normalisé (ex: 'temperature', 'humidite')
     */
    public function normaliserNomCapteur(string $nomRaw): string
    {
        $nomRaw = strtolower($nomRaw);

        if (in_array($nomRaw, ['temp', 't', 'temperature'])) {
            return 'temperature';
        } elseif (in_array($nomRaw, ['hum', 'h', 'humidite', 'humidity'])) {
            return 'humidite';
        } elseif ($nomRaw === 'co2') {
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
     * Traite et normalise les données de capteurs
     * 
     * @param CaptureDTO[] $donnees
     * @return array
     */
    public function traiterDonnees(array $donnees): array
    {
        if (empty($donnees) || !is_array($donnees)) {
            return [];
        }

        // Trier par date (plus récentes d'abord)
        usort($donnees, function($a, $b) {
            return $b->getDateCapture() <=> $a->getDateCapture();
        });

        $donneesAvecPourcentage = [];
        $typesTraites = [];

        foreach ($donnees as $donnee) {
            $nomRaw = strtolower((string) $donnee->getNom());
            $nomDonnee = $this->normaliserNomCapteur($nomRaw);

            // Ignorer types non pertinents
            if ($this->doitIgnorer($nomDonnee)) {
                continue;
            }

            // Déjà traité ? (on veut une seule lecture la plus récente par type)
            if (in_array($nomDonnee, $typesTraites)) {
                continue;
            }

            // Valeur en float (sécuriser si chaîne ou null)
            $valRaw = $donnee->getValeur();
            $valFloat = is_numeric($valRaw) ? (float) $valRaw : 0.0;

            $resultat = $this->analysisService->calculerPourcentageEtStatut(
                $nomDonnee,
                $valFloat
            );

            $donneesAvecPourcentage[] = [
                'donnee' => [
                    'nom' => $nomDonnee,
                    'valeur' => $valRaw,
                    'dateCapture' => $donnee->getDateCapture(),
                ],
                'pourcentage' => $resultat['pourcentage'],
                'statutClasse' => $resultat['statutClasse'],
                'statutLabel' => $resultat['statutLabel'],
                'labelIdeal' => $resultat['labelIdeal'],
            ];

            $typesTraites[] = $nomDonnee;
        }

        return $this->trierParOrdreAffichage($donneesAvecPourcentage);
    }

    /**
     * Trie les données dans l'ordre d'affichage souhaité
     */
    private function trierParOrdreAffichage(array $donneesAvecPourcentage): array
    {
        if (empty($donneesAvecPourcentage)) {
            return [];
        }

        $ordre = ['temperature', 'humidite', 'co2'];
        $donneesTriees = [];

        foreach ($ordre as $nomType) {
            foreach ($donneesAvecPourcentage as $k => $entry) {
                $entryNom = null;
                if (is_array($entry['donnee'])) {
                    $entryNom = strtolower((string) ($entry['donnee']['nom'] ?? ''));
                } elseif (is_object($entry['donnee']) && method_exists($entry['donnee'], 'getNom')) {
                    $entryNom = strtolower((string) $entry['donnee']->getNom());
                }

                if ($entryNom === $nomType) {
                    $donneesTriees[] = $entry;
                    unset($donneesAvecPourcentage[$k]);
                }
            }
        }

        // Ajouter les autres types de données non standards
        foreach ($donneesAvecPourcentage as $entry) {
            $donneesTriees[] = $entry;
        }

        return $donneesTriees;
    }
}
