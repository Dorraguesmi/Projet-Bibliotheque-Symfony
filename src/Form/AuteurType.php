<?php

namespace App\Form;

use App\Entity\Auteur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AuteurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['placeholder' => 'Ex : Fabien'],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'attr' => ['placeholder' => 'Ex : Potencier'],
            ])
            ->add('biographie', TextareaType::class, [
                'label' => 'Biographie',
                'required' => false, // champ facultatif
                'attr' => [
                    'rows' => 5,
                    'placeholder' => "Quelques lignes sur l'auteur",
                ],
            ]);

        // Pas de champ "livres" ici :
        // les auteurs d'un livre se choisissent dans le formulaire Livre.
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Auteur::class,
        ]);
    }
}