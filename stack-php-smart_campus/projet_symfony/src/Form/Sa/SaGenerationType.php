<?php

namespace App\Form\Sa;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Range;

/**
 * Formulaire pour la génération automatique de Systèmes d'Acquisition (SA).
 */
class SaGenerationType extends AbstractType
{
    /**
     * Construit le formulaire de génération de SA.
     *
     * @param FormBuilderInterface $builder Le constructeur de formulaire
     * @param array $options Les options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité à générer',
                'constraints' => [
                    new Range(['min' => 1, 'max' => 50]),
                ],
            ]);
    }
}
