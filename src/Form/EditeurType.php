<?php

namespace App\Form;

use App\Entity\Editeur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class EditeurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomEditeur', TextType::class, [
                'label' => "Nom de l'éditeur",
                'attr' => ['placeholder' => 'Ex : Éditions Carthage'],
                'constraints' => [
                    new NotBlank(message: "Le nom de l'éditeur est obligatoire."),
                    new Length(max: 255, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('pays', TextType::class, [
                'label' => 'Pays',
                'attr' => ['placeholder' => 'Ex : Tunisie'],
                'constraints' => [
                    new NotBlank(message: 'Le pays est obligatoire.'),
                    new Length(max: 255, maxMessage: 'Le pays ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse',
                'attr' => ['placeholder' => 'Ex : Rue Habib Bourguiba, Sfax'],
                'constraints' => [
                    new NotBlank(message: "L'adresse est obligatoire."),
                    new Length(max: 255, maxMessage: "L'adresse ne peut pas dépasser {{ limit }} caractères."),
                ],
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone',
                'attr' => ['placeholder' => 'Ex : 74 000 001'],
                'constraints' => [
                    new NotBlank(message: 'Le téléphone est obligatoire.'),
                    new Length(max: 255, maxMessage: 'Le téléphone ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Editeur::class,
        ]);
    }
}