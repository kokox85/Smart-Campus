<?php

namespace App\Controller;

use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Repository\DonneesRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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
                //Récupération des 100 dernières données pour s'assurer d'avoir les 3 types récents
                $donnees = $donneesRepository->findBy(
                    ['salle' => $salleChoisie],
                    ['dateCapture' => 'DESC'],
                    100
                );

                $typesTraites = [];

                if (!empty($donnees)) {
                    $derniereDate = $donnees[0]->getDateCapture();

                    $systeme = $donnees[0]->getSystemeAcquisition();
                    if ($systeme) {
                        $capteur = $systeme->getEtat();
                        $dateCreationCapteur = $systeme->getDateCreation();
                    }
                }

                //Traitement des données, en ne gardant que la lecture la plus récente pour chaque type
                foreach ($donnees as $donnee) {
                    $nomDonnee = strtolower($donnee->getNom());

                    if (in_array($nomDonnee, ['occupation', 'lumière'])) {
                        continue;
                    }
                    if (in_array($nomDonnee, $typesTraites)) {
                        continue;
                    }

                    $resultat = $this->calculerPourcentageEtStatut(
                        $donnee->getNom(),
                        (float) $donnee->getValeur()
                    );

                    $donneesAvecPourcentage[] = [
                        'donnee'      => $donnee,
                        'pourcentage' => $resultat['pourcentage'],
                        'statutClasse' => $resultat['statutClasse'],
                        'statutLabel' => $resultat['statutLabel'],
                        'labelIdeal' => $resultat['labelIdeal'],
                    ];

                    $typesTraites[] = $nomDonnee;
                }
            }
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

    #[Route('/donnees-embed', name: 'app_donnees_salle_embed')]
    public function embed(
        BatimentRepository $batimentRepository,
        SalleRepository    $salleRepository,
        DonneesRepository  $donneesRepository,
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

        // Si aucune salle n'est choisie, sélectionner la première salle disponible
        if (!$idSalleChoisie && !empty($batiments)) {
            $premierBatiment = $batiments[0];
            $sallesDuBatiment = $salleRepository->findByBatiment($premierBatiment->getId());

            if (!empty($sallesDuBatiment)) {
                $premiereSalle = $sallesDuBatiment[0];
                $idSalleChoisie = $premiereSalle->getId();
                $idBatimentChoisi = $premierBatiment->getId();
            }
        }

        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);

            if ($salleChoisie) {
                //Récupération des 100 dernières données pour s'assurer d'avoir les 3 types récents
                $donnees = $donneesRepository->findBy(
                    ['salle' => $salleChoisie],
                    ['dateCapture' => 'DESC'],
                    100
                );

                $typesTraites = [];

                if (!empty($donnees)) {
                    $derniereDate = $donnees[0]->getDateCapture();

                    $systeme = $donnees[0]->getSystemeAcquisition();
                    if ($systeme) {
                        $capteur = $systeme->getEtat();
                        $dateCreationCapteur = $systeme->getDateCreation();
                    }
                }

                //Traitement des données, en ne gardant que la lecture la plus récente pour chaque type
                foreach ($donnees as $donnee) {
                    $nomDonnee = strtolower($donnee->getNom());

                    if (in_array($nomDonnee, ['occupation', 'lumière'])) {
                        continue;
                    }
                    if (in_array($nomDonnee, $typesTraites)) {
                        continue;
                    }

                    $resultat = $this->calculerPourcentageEtStatut(
                        $donnee->getNom(),
                        (float) $donnee->getValeur()
                    );

                    $donneesAvecPourcentage[] = [
                        'donnee'      => $donnee,
                        'pourcentage' => $resultat['pourcentage'],
                        'statutClasse' => $resultat['statutClasse'],
                        'statutLabel' => $resultat['statutLabel'],
                        'labelIdeal' => $resultat['labelIdeal'],
                    ];

                    $typesTraites[] = $nomDonnee;
                }
            }
        }

        return $this->render('donnees_salle/embed.html.twig', [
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

            $data[] = [
                'id' => $salle->getId(),
                'nom' => $nomSalle,
            ];
        }

        return $this->json($data);
    }
}