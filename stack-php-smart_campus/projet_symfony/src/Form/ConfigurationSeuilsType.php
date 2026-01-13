<?php

namespace App\Form;

use App\Entity\SeuilsSalle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Formulaire de configuration des seuils d'alerte pour les salles.
 * Permet de définir les plages optimales de température, humidité et CO2.
 */
class ConfigurationSeuilsType extends AbstractType
{
    /**
     * Construit le formulaire de configuration des seuils.
     *
     * @param FormBuilderInterface $builder Le constructeur de formulaire
     * @param array $options Les options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('temperature_min', NumberType::class, [
                'label' => 'Température Min',
                'property_path' => 'temperatureOptimaleMin',
                'constraints' => [
                    new Assert\Range(['min' => 0, 'max' => 40]),
                    new Assert\NotNull()
                ]
            ])
            ->add('temperature_max', NumberType::class, [
                'label' => 'Température Max',
                'property_path' => 'temperatureOptimaleMax',
                'constraints' => [
                    new Assert\Range(['min' => 0, 'max' => 40]),
                    new Assert\NotNull()
                ]
            ])
            ->add('humidite_min', NumberType::class, [
                'label' => 'Humidité Min',
                'property_path' => 'humiditeOptimaleMin',
                'constraints' => [
                    new Assert\Range(['min' => 0, 'max' => 100]),
                    new Assert\NotNull()
                ]
            ])
            ->add('humidite_max', NumberType::class, [
                'label' => 'Humidité Max',
                'property_path' => 'humiditeOptimaleMax',
                'constraints' => [
                    new Assert\Range(['min' => 0, 'max' => 100]),
                    new Assert\NotNull()
                ]
            ])
            ->add('co2_min', IntegerType::class, [
                'label' => 'CO2 Min',
                'property_path' => 'co2OptimalMin',
                'constraints' => [
                    new Assert\Range(['min' => 0, 'max' => 5000]),
                    new Assert\NotNull()
                ]
            ])
            ->add('co2_max', IntegerType::class, [
                'label' => 'CO2 Max',
                'property_path' => 'co2OptimalMax',
                'constraints' => [
                    new Assert\Range(['min' => 0, 'max' => 5000]),
                    new Assert\NotNull()
                ]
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
            'data_class' => SeuilsSalle::class,
            'constraints' => [
    /**
     * Valide la cohérence des plages de valeurs (Min < Max).
     *
     * @param mixed $data Les données du formulaire (objet SeuilsSalle)
     * @param ExecutionContextInterface $context Le contexte de validation
     */
                new Assert\Callback([$this, 'validateRanges'])
            ]
        ]);
    }

    public function validateRanges($data, ExecutionContextInterface $context): void
    {
        if ($data->getTemperatureOptimaleMin() >= $data->getTemperatureOptimaleMax()) {
            $context->buildViolation('La température maximale doit être supérieure à la minimale')
                ->atPath('temperature_max')
                ->addViolation();
        }
        if ($data->getHumiditeOptimaleMin() >= $data->getHumiditeOptimaleMax()) {
            $context->buildViolation('L\'humidité maximale doit être supérieure à la minimale')
                ->atPath('humidite_max')
                ->addViolation();
        }
        if ($data->getCo2OptimalMin() >= $data->getCo2OptimalMax()) {
            $context->buildViolation('Le CO2 maximal doit être supérieur au minimal')
                ->atPath('co2_max')
                ->addViolation();
        }
    }
}
