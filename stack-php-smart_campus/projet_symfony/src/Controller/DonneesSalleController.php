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
        $statutClasse = 'optimal';
        $statutLabel = 'Optimal';
        $labelIdeal = '';
        $dateActuelle = new \DateTime();
        $mois = (int) $dateActuelle->format('m');

        // --- 1. Définition des bornes et du statut (Couleur) ---

        if ($nom === 'Température') {
            // Hiver (Novembre (11) à Mai (5))
            if ($mois >= 11 || $mois <= 5) {
                $min = 10.0; $max = 30.0;
                $vertMin = 17.0; $vertMax = 21.0;

                // CORRECTION Température (Hiver): Rouge > 24.0
                $jauneFroidMin = 14.0;
                $jauneChaudMax = 24.0;
                $labelIdeal = "Idéal: 17-21°C";
            }
            // Été (Juin (6) à Septembre (9) et Automne/Hors saison par défaut)
            else {
                $min = 15.0; $max = 30.0;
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

        } elseif ($nom === 'CO2') {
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

        } elseif ($nom === 'Humidité') {
            // --- Logique saisonnière pour l'Humidité ---

            // Hiver (Novembre (11) à Mai (5))
            if ($mois >= 11 || $mois <= 5) {
                $min = 20.0; $max = 75.0;
                $vertMin = 40.0; $vertMax = 60.0;

                // CORRECTION Humidité (Hiver): Rouge > 75.0
                $jauneMin = 35.0;
                $jauneMax = 75.0;
                $labelIdeal = "Idéal: 40-60% (Hiver)";
            }
            // Été (Juin (6) à Septembre (9) et Automne/Hors saison par défaut)
            else {
                $min = 20.0; $max = 80.0;
                $vertMin = 50.0; $vertMax = 70.0;

                $jauneMin = 45.0;
                $jauneMax = 75.0;
                $labelIdeal = "Idéal: 50-70% (Été)";
            }

            // Logique du statut pour l'Humidité (commun aux deux saisons)
            if ($valeur < $jauneMin || $valeur > $jauneMax) {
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

        if ($pourcentage < 1 && $valeur < $max) {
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
        // Persistance du bâtiment sélectionné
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
                $donnees = $donneesRepository->findBy(
                    ['salle' => $salleChoisie],
                    ['dateCapture' => 'DESC']
                );

                if (!empty($donnees)) {
                    $derniereDate = $donnees[0]->getDateCapture();

                    $systeme = $donnees[0]->getSystemeAcquisition();
                    if ($systeme) {
                        $capteur = $systeme->getStatut();
                        $dateCreationCapteur = $systeme->getDateCreation();
                    }
                }

                // Filtrage des données indésirables (Occupation et Lumière)
                foreach ($donnees as $donnee) {
                    $nomDonnee = $donnee->getNom();

                    if ($nomDonnee === 'Occupation' || $nomDonnee === 'Lumière') {
                        continue;
                    }

                    $resultat = $this->calculerPourcentageEtStatut(
                        $nomDonnee,
                        (float) $donnee->getValeur()
                    );

                    $donneesAvecPourcentage[] = [
                        'donnee'      => $donnee,
                        'pourcentage' => $resultat['pourcentage'],
                        'statutClasse' => $resultat['statutClasse'],
                        'statutLabel' => $resultat['statutLabel'],
                        'labelIdeal' => $resultat['labelIdeal'],
                    ];
                }
            }
        }

        return $this->render('donnees_salle/index.html.twig', [
            'batiments'      => $batiments,
            'donnees'        => $donneesAvecPourcentage,
            'idSalleChoisie' => $idSalleChoisie,
            'salleChoisie'   => $salleChoisie,
            'derniereDate'   => $derniereDate,
            'capteur'        => $capteur,
            'dateCreationCapteur' => $dateCreationCapteur,
            // Transmission de l'ID du bâtiment sélectionné
            'idBatimentChoisi' => $idBatimentChoisi,
        ]);
    }

    #[Route('/salles-par-batiment/{idBatiment}', name: 'app_salles_par_batiment', methods: ['GET'])]
    public function getSallesParBatiment(int $idBatiment, SalleRepository $salleRepository): Response
    {
        $salles = $salleRepository->findByBatiment($idBatiment);

        $data = [];
        foreach ($salles as $salle) {
            $data[] = [
                'id' => $salle->getId(),
                'nom' => $salle->getNomSalle(),
            ];
        }

        return $this->json($data);
    }
}