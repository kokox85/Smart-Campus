<?php

namespace App\Form\Filter;

use App\Entity\Batiment;
use App\Entity\Salle;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de filtre pour la recherche d'alertes.
 */
class AlerteFilterType extends AbstractType
{
    /**
     * Construit le formulaire de filtre des alertes.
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
                'placeholder' => 'Tous les bâtiments',
            ])
            ->add('salle', EntityType::class, [
                'class' => Salle::class,
                'choice_label' => 'nomSalle',
                'required' => false,
                'placeholder' => 'Toutes les salles',
            ])
            ->add('type', ChoiceType::class, [
                'choices' => [
                    'Température' => 'temperature',
                    'Humidité' => 'humidite',
                    'CO2' => 'co2',
                ],
                'required' => false,
                'placeholder' => 'Tous les types',
            ])
            ->add('gravite', ChoiceType::class, [
                'choices' => [
                    'Critique' => 'critique',
                    'Avertissement' => 'avertissement',
                ],
                'required' => false,
                'placeholder' => 'Toutes gravités',
            ])
            ->add('date_debut', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
            ])
            ->add('date_fin', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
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
