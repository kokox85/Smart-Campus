<?php

namespace App\Controller;

use App\Service\Historique\HistoriqueService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\FormFactoryInterface;

/**
 * Contrôleur pour l'historique des données de capteurs.
 */
final class HistoriqueController extends AbstractController
{
    /**
     * Affiche la page d'historique avec filtres et graphiques.
     */
    #[Route('/historique', name: 'app_historique')]
    public function index(
        Request $request,
        HistoriqueService $historiqueService,
        FormFactoryInterface $formFactory
    ): Response
    {
        // Crée le formulaire sans préfixe (génère ?batiment=1 au lieu de ?form[batiment]=1)
        $form = $formFactory->createNamed('', \App\Form\Filter\HistoriqueFilterType::class);

        // Récupère les données GET et les convertit (IDs → objets entités, strings → DateTime)
        $form->handleRequest($request);

        // Extrait les données du formulaire
        $formData = $form->getData();

        // Prépare les filtres pour le service (normalise les noms de clés)
        $filtres = [
            'batiment' => $formData['batiment'] ?? null,      // Objet Batiment ou null
            'salle' => $formData['salle'] ?? null,            // Objet Salle ou null
            'dateDebut' => $formData['date_debut'] ?? null,   // Objet DateTime ou null
            'dateFin' => $formData['date_fin'] ?? null,       // Objet DateTime ou null
        ];

        // Récupère les données (salles, graphiques) via le service
        $data = $historiqueService->prepareHistoriqueData($filtres);

        // Ajoute la vue du formulaire pour le template Twig
        $data['form'] = $form->createView();

        return $this->render('historique/index.html.twig', $data);
    }
}
