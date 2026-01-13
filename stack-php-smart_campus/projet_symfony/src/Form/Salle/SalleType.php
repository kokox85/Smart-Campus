<?php

namespace App\Form\Salle;

use App\Entity\Etage;
use App\Entity\Salle;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

/**
 * Formulaire de création et d'édition d'une salle.
 */
class SalleType extends AbstractType
{
    /**
     * Construit le formulaire de salle.
     *
     * @param FormBuilderInterface $builder Le constructeur de formulaire
     * @param array $options Les options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomSalle', TextType::class, [
                'label' => 'Nom de la salle',
                'constraints' => [
                    new NotBlank(),
                    new Length(['min' => 2, 'max' => 50]),
                ],
            ])
            ->add('etage', EntityType::class, [
                'class' => Etage::class,
                'choice_label' => function (Etage $etage) {
                    return 'Étage ' . $etage->getNumeroEtage() . ' - Bâtiment ' . $etage->getBatiment()->getNomBatiment();
                },
                'label' => 'Étage',
                'placeholder' => 'Choisir un étage',
            ])
            ->add('nombreFenetre', IntegerType::class, [
                'label' => 'Nombre de fenêtres',
                'constraints' => [
                    new Range(['min' => 0]),
                ],
            ])
            ->add('exposition', ChoiceType::class, [
                'choices' => [
                    'Nord' => 'Nord',
                    'Sud' => 'Sud',
                    'Est' => 'Est',
                    'Ouest' => 'Ouest',
                ],
                'placeholder' => 'Choisir l\'exposition',
            ]);
    }

    /**
     * Configure les options par défaut du formulaire.
     *
     * @param OptionsResolver $resolver Le résolveur d'options
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Salle::class,
        ]);
    }
}
