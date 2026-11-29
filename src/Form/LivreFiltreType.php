<?php

namespace App\Form;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LivreFiltreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('motCle', SearchType::class, [
                'label' => 'Titre',
                'required' => false,
                'attr' => ['placeholder' => 'Rechercher un titre...'],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'designation',
                'label' => 'Catégorie',
                'required' => false,
                'placeholder' => 'Toutes les catégories',
            ])
            ->add('auteur', EntityType::class, [
                'class' => Auteur::class,
                'choice_label' => fn(Auteur $a) => $a->getPrenom() . ' ' . $a->getNom(),
                'label' => 'Auteur',
                'required' => false,
                'placeholder' => 'Tous les auteurs',
            ])
            ->add('editeur', EntityType::class, [
                'class' => Editeur::class,
                'choice_label' => 'nomEditeur',
                'label' => 'Éditeur',
                'required' => false,
                'placeholder' => 'Tous les éditeurs',
            ])
            ->add('filtrer', SubmitType::class, [
                'label' => 'Rechercher',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }

    // Nom vide : les paramètres sont ?categorie=1&auteur=2 (au lieu de ?livre_filtre[categorie]=1)
    public function getBlockPrefix(): string
    {
        return '';
    }
}
