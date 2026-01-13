<?php

namespace App\Form\Sa;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Formulaire pour le renommage d'un Système d'Acquisition (SA).
 */
class SaRenameType extends AbstractType
{
    /**
     * Construit le formulaire de renommage.
     *
     * @param FormBuilderInterface $builder Le constructeur de formulaire
     * @param array $options Les options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom_sa', TextType::class, [
                'label' => 'Nouveau nom',
                'constraints' => [
                    new NotBlank(),
                    new Length(['min' => 3, 'max' => 50]),
                ],
            ]);
    }
}
