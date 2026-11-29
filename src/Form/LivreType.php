<?php

namespace App\Form;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Livre;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LivreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre',
                'attr' => ['placeholder' => 'Titre du livre'],
            ])
            ->add('isbn', TextType::class, [
                'label' => 'ISBN',
                'attr' => [
                    'placeholder' => '13 chiffres',
                    'maxlength' => 13,
                ],
            ])
            ->add('nbPages', IntegerType::class, [
                'label' => 'Nombre de pages',
                'attr' => ['min' => 1],
            ])
            ->add('nbExemplaires', IntegerType::class, [
                'label' => "Nombre d'exemplaires",
                'attr' => ['min' => 0],
            ])
            ->add('prix', MoneyType::class, [
                'label' => 'Prix',
                'currency' => 'TND', // affiche "TND" à côté du champ
            ])
            ->add('dateEdition', DateTimeType::class, [
                'label' => "Date d'édition",
                'widget' => 'single_text', // un seul champ date + heure
            ])

            // Relation ManyToOne -> liste déroulante
            ->add('editeur', EntityType::class, [
                'class' => Editeur::class,
                'choice_label' => 'nomEditeur',
                'label' => 'Éditeur',
                'placeholder' => '-- Choisir un éditeur --',
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'designation',
                'label' => 'Catégorie',
                'placeholder' => '-- Choisir une catégorie --',
            ])

            // Relation ManyToMany -> cases à cocher
            ->add('auteurs', EntityType::class, [
                'class' => Auteur::class,
                'choice_label' => function (Auteur $auteur) {
                    return $auteur->getPrenom() . ' ' . $auteur->getNom();
                },
                'label' => 'Auteurs',
                'multiple' => true,  // plusieurs auteurs possibles
                'expanded' => true,  // cases à cocher au lieu d'une liste
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Livre::class,
        ]);
    }
}