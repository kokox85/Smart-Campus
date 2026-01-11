<?php

namespace App\Controller;

use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Repository\SystemeAcquisitionRepository;
use App\Repository\DonneesRepository;
use App\Service\Capture\Capture as CaptureService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\src\Service\Capture\Capture;
final class DonneesSalleController extends AbstractController
{
    /**
     * Calcule le pourcentage de remplissage de la barre de progression
     * et détermine la classe et le label de statut (pour la couleur et l'affichage).
     */
    private function calculerPourcentageEtStatut(string $nom, float $valeur): array
    {
        // Normaliser le nom en minuscules pour la comparaison (ex: 'temperature', 'co2').
        $nomNormalise = strtolower($nom);

        $statutClasse = 'optimal';
        $statutLabel = 'Optimal';
        $labelIdeal = '';
        $dateActuelle = new \DateTime();
        $mois = (int) $dateActuelle->format('m');

        // --- 1. Définition des bornes et du statut (Couleur) ---

        if ($nomNormalise === 'temperature') {
            // La logique saisonnière de la Température est conservée

            // Hiver (Novembre (11) à Mai (5))
            if ($mois >= 11 || $mois <= 5) {
                $min = 0.0; $max = 40.0;
                $vertMin = 17.0; $vertMax = 21.0;

                $jauneFroidMin = 14.0;
                $jauneChaudMax = 23.0;
                $labelIdeal = "Idéal: 17-21°C";
            }
            // Été (Juin (6) à Octobre (10))
            else {
                $min = 0.0; $max = 40.0;
                $vertMin = 24.0; $vertMax = 28.0;
                $jauneFroidMin = 22.0;
                $jauneChaudMax = 30.0;
                $labelIdeal = "Idéal: 24-28°C";
            }

            // Logique du statut pour la Température (commun aux deux saisons)
            if ($valeur < $jauneFroidMin || $valeur > $jauneChaudMax) {
                $statutClasse = 'danger-haut';
                $statutLabel = 'Critique';
            } elseif ($valeur < $vertMin || $valeur > $vertMax) {
                $statutClasse = 'warning';
                $statutLabel = ($valeur < $vertMin) ? 'Froid' : 'Chaud';
            } else {
                $statutClasse = 'optimal';
                $statutLabel = 'Optimal';
            }

        } elseif ($nomNormalise === 'co2') {
            $min = 400.0; $max = 2000.0;
            $labelIdeal = "Idéal: 440-1000 ppm";

            if ($valeur >= 1500) {
                $statutClasse = 'danger-haut';
                $statutLabel = 'Élevé';
            } elseif ($valeur >= 1000) {
                $statutClasse = 'warning';
                $statutLabel = 'Modéré';
            } else {
                $statutClasse = 'optimal';
                $statutLabel = 'Optimal';
            }

        } elseif ($nomNormalise === 'humidite') {

            $min = 20.0;
            $max = 80.0;

            $vertMin = 40.0;
            $vertMax = 60.0;

            $jauneMin = 35.0;
            $jauneMax = 65.0;

            $labelIdeal = "Idéal: 40-60%";

            // Logique du statut pour l'Humidité
            // La plage Critique (Rouge) commence maintenant si < 35% OU >= 65%
            if ($valeur < $jauneMin || $valeur >= $jauneMax) {
                $statutClasse = 'danger-haut';
                $statutLabel = 'Critique';
            } elseif ($valeur < $vertMin || $valeur > $vertMax) {
                $statutClasse = 'warning';
                $statutLabel = ($valeur < $vertMin) ? 'Faible' : 'Élevé';
            } else {
                $statutClasse = 'optimal';
                $statutLabel = 'Optimal';
            }

        } else {
            return ['pourcentage' => 0, 'statutClasse' => 'optimal', 'statutLabel' => '—', 'labelIdeal' => '—'];
        }


        // --- 2. Calcul du pourcentage (basé sur $min et $max) ---

        if ($valeur <= $min) {
            $pourcentage = 0;
        } elseif ($valeur >= $max) {
            $pourcentage = 100;
        } else {
            $plage = $max - $min;
            if ($plage == 0) {
                $pourcentage = 50;
            } else {
                $pourcentage = (($valeur - $min) / $plage) * 100;
            }
        }

        // Garder au moins 5% si la valeur est supérieure à min (pour la visibilité de la barre)
        if ($pourcentage < 1 && $valeur > $min) {
            $pourcentage = 5;
        }

        return [
            'pourcentage' => (int) round($pourcentage),
            'statutClasse' => $statutClasse,
            'statutLabel' => $statutLabel,
            'labelIdeal' => $labelIdeal,
        ];
    }

    #[Route('/donnees', name: 'app_donnees_salle')]
    public function index(
        BatimentRepository $batimentRepository,
        SalleRepository    $salleRepository,
        DonneesRepository  $donneesRepository,
        CaptureService     $captureService,
        Request            $request
    ): Response
    {
        $batiments = $batimentRepository->findAll();
        $idBatimentChoisi = $request->request->get('batiment');
        $idSalleChoisie = $request->request->get('salle');

        $donneesAvecPourcentage = [];
        $salleChoisie = null;
        $derniereDate = null;
        $capteur = null;
        $dateCreationCapteur = null;

        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);

            if ($salleChoisie) {
                if ($salleChoisie) {
                    // Récupération via API (Capture retourne maintenant des DTOs)
                    $captures = [];
                    try {
                        $captures = $captureService->getLast($salleChoisie->getNomSalle());
                    } catch (\Exception $e) {
                        $captures = [];
                    }

                    // Les éléments retournés sont des CaptureDTO; on les utilise directement
                    $donnees = $captures;
                }

                $typesTraites = [];

                if (!empty($donnees)) {
                    $derniereDate = $donnees[0]->getDateCapture();

                }


                // `getSystemesAcquisition()` retourne une Collection (OneToMany).
                // Récupérer le premier `SystemeAcquisition` s'il existe.
                $systemes = $salleChoisie->getSystemesAcquisition();
                if ($systemes && !$systemes->isEmpty()) {
                    $sa = $systemes->first();
                    if (is_object($sa)) {
                        if (method_exists($sa, 'getNomSysteme')) {
                            $capteur = $sa->getNomSysteme();
                        } elseif (method_exists($sa, 'getEtat')) {
                            $capteur = $sa->getEtat();
                        }

                        if (method_exists($sa, 'getDateCreation')) {
                            $dateCreationCapteur = $sa->getDateCreation();
                        }
                    }
                }

                // Traitement des données : trier par date (plus récentes d'abord),
                // normaliser les noms (ex. 'temp' -> 'temperature', 'hum' -> 'humidite')
                // et ne garder que la lecture la plus récente par type.
                if (!empty($donnees) && is_array($donnees)) {
                    usort($donnees, function($a, $b) {
                        return $b->getDateCapture() <=> $a->getDateCapture();
                    });

                    foreach ($donnees as $donnee) {
                        $nomRaw = strtolower((string) $donnee->getNom());

                        // Normalisation des noms de capteurs retournés par le DTO/API
                        $nomDonnee = $nomRaw;
                        if (in_array($nomRaw, ['temp', 't', 'temperature'])) {
                            $nomDonnee = 'temperature';
                        } elseif (in_array($nomRaw, ['hum', 'h', 'humidite', 'humidity'])) {
                            $nomDonnee = 'humidite';
                        } elseif ($nomRaw === 'co2') {
                            $nomDonnee = 'co2';
                        }

                        // Ignorer types non pertinents
                        if (in_array($nomDonnee, ['occupation', 'lumière', 'lumiere'])) {
                            continue;
                        }

                        // Déjà traité ? (on veut une seule lecture la plus récente par type)
                        if (in_array($nomDonnee, $typesTraites)) {
                            continue;
                        }

                        // Valeur en float (sécuriser si chaîne ou null)
                        $valRaw = $donnee->getValeur();
                        $valFloat = is_numeric($valRaw) ? (float) $valRaw : 0.0;

                        $resultat = $this->calculerPourcentageEtStatut(
                            $nomDonnee,
                            $valFloat
                        );

                        $donneesAvecPourcentage[] = [
                            // Fournir un objet/array simplifié avec un nom normalisé
                            // pour que le template Twig reconnaisse 'temperature'/'humidite'/'co2'
                            'donnee'      => [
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
                }
            }
        }

        // Forcer un ordre d'affichage constant : température, humidite, co2
        if (!empty($donneesAvecPourcentage) && is_array($donneesAvecPourcentage)) {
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

            // Append any remaining entries (other sensor types) after the ordered ones
            foreach ($donneesAvecPourcentage as $entry) {
                $donneesTriees[] = $entry;
            }

            $donneesAvecPourcentage = $donneesTriees;
        }

        return $this->render('donnees_salle/index.html.twig', [
            'batiments'      => $batimentRepository->findAll(),
            'donnees'        => $donneesAvecPourcentage,
            'idSalleChoisie' => $idSalleChoisie,
            'salleChoisie'   => $salleChoisie,
            'derniereDate'   => $derniereDate,
            'capteur'        => $capteur,
            'dateCreationCapteur' => $dateCreationCapteur,
            'idBatimentChoisi' => $idBatimentChoisi,
        ]);
    }

    #[Route('/salles-par-batiment/{idBatiment}', name: 'app_salles_par_batiment', methods: ['GET'])]
    public function getSallesParBatiment(int $idBatiment, SalleRepository $salleRepository): Response
    {
        $salles = $salleRepository->findByBatiment($idBatiment);

        $data = [];
        foreach ($salles as $salle) {
            $nomSalle = $salle->getNomSalle() ?? 'Salle sans nom';
            if($salle->getDbname() != null)
            {
                $data[] = [
                'id' => $salle->getId(),
                'nom' => $nomSalle,
            ];
            }
            
        }

        return $this->json($data);
    }
}