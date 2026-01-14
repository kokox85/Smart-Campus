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
 */
class HistoriqueFilterType extends AbstractType
{
    /**
     * Construit le formulaire de filtre de l'historique.
     *
     * @param FormBuilderInterface $builder Le constructeur de formulaire
     * @param array $options Les options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('batiment', EntityType::class, [
                'class' => Batiment::class,
                'choice_label' => 'nomBatiment',
                'required' => false,
                'placeholder' => 'Sélectionner un bâtiment',
            ])
            ->add('salle', EntityType::class, [
                'class' => Salle::class,
                'choice_label' => 'nomSalle',
                'required' => false,
                'placeholder' => 'Sélectionner une salle',
            ])
            ->add('date_debut', DateTimeType::class, [
                'widget' => 'single_text',
                'required' => false,
                'html5' => true,
            ])
            ->add('date_fin', DateTimeType::class, [
                'widget' => 'single_text',
                'required' => false,
                'html5' => true,
            ])
        ;
    }

    /**
     * Configure les options par défaut du formulaire (GET, pas de CSRF).
     *
     * @param OptionsResolver $resolver Le résolveur d'options
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }
}
