<?php

namespace App\Form\Filter;

use App\Entity\Batiment;
use App\Entity\Salle;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de filtre pour la visualisation des données des salles.
 */
class DonneesSalleFilterType extends AbstractType
{
    /**
     * Construit le formulaire de filtre des données.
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
                'placeholder' => 'Tout le bâtiment',
                'required' => false,
            ])
            ->add('salle', EntityType::class, [
                'class' => Salle::class,
                'choice_label' => 'nomSalle',
                'placeholder' => 'Toutes les salles',
                'required' => false,
            ])
        ;
    }

    /**
     * Configure les options par défaut du formulaire.
     *
     * @param OptionsResolver $resolver Le résolveur d'options
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'POST',
            'csrf_protection' => false,
        ]);
    }
}
