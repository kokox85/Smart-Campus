<?php

namespace App\Form\Filter;

use App\Entity\Batiment;
use App\Entity\Salle;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de filtre pour l'historique des données des salles.
 *
 * Ce formulaire permet de filtrer l'affichage de l'historique selon :
 * - Un bâtiment spécifique
 * - Une salle spécifique
 * - Une période (date/heure de début et de fin)
 *
 * Le formulaire utilise la méthode GET pour que les filtres soient visibles dans l'URL
 * et puissent être partagés ou mis en favoris.
 */
class HistoriqueFilterType extends AbstractType
{
    /**
     * Construit le formulaire de filtre de l'historique.
     *
     * @param FormBuilderInterface $builder Le constructeur de formulaire fourni par Symfony
     * @param array $options Les options du formulaire (non utilisées ici)
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Champ de sélection du bâtiment
            ->add('batiment', EntityType::class, [
                'class' => Batiment::class,              // Type d'entité à charger (table Batiment)
                'choice_label' => 'nomBatiment',          // Propriété à afficher dans le select
                'required' => false,                      // Le champ n'est pas obligatoire
                'placeholder' => 'Sélectionner un bâtiment', // Texte par défaut quand aucun choix
            ])

            // Champ de sélection de la salle
            ->add('salle', EntityType::class, [
                'class' => Salle::class,                 // Type d'entité à charger (table Salle)
                'choice_label' => 'nomSalle',            // Propriété à afficher dans le select
                'required' => false,                     // Le champ n'est pas obligatoire
                'placeholder' => 'Sélectionner une salle', 
            ])

            // Champ de sélection de la date/heure de début
            ->add('date_debut', DateTimeType::class, [
                'widget' => 'single_text',               // Génère un seul input HTML au lieu de plusieurs selects
                'required' => false,                     // Le champ n'est pas obligatoire
                'html5' => true,                         // Génère un input datetime-local HTML5
            ])

            // Champ de sélection de la date/heure de fin
            ->add('date_fin', DateTimeType::class, [
                'widget' => 'single_text',               // Génère un seul input HTML
                'required' => false,                     // Le champ n'est pas obligatoire
                'html5' => true,                         // Génère un input datetime-local HTML5 (format: YYYY-MM-DDTHH:mm)
            ])
        ;
    }

    /**
     * Configure les options par défaut du formulaire.
     *
     * - Méthode GET : Les données du formulaire sont envoyées dans l'URL (ex: ?batiment=1&salle=2)
     *   Cela permet de partager l'URL avec les filtres actifs
     *
     * - CSRF désactivé : La protection CSRF n'est pas nécessaire pour un formulaire en GET
     *   car il ne modifie pas de données côté serveur
     *
     * @param OptionsResolver $resolver Le résolveur d'options Symfony
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',              // Utilise la méthode GET au lieu de POST
            'csrf_protection' => false,     // Désactive la protection CSRF (inutile en GET)
        ]);
    }
}
