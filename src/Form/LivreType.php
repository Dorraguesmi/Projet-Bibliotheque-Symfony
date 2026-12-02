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
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class LivreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre',
                'attr' => ['placeholder' => 'Titre du livre'],
                'constraints' => [
                    new NotBlank(message: 'Le titre est obligatoire.'),
                    new Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('isbn', TextType::class, [
                'label' => 'ISBN',
                'attr' => [
                    'placeholder' => '13 chiffres',
                    'maxlength' => 13,
                ],
                'constraints' => [
                    new NotBlank(message: "L'ISBN est obligatoire."),
                    new Length(max: 13, maxMessage: "L'ISBN ne peut pas dépasser {{ limit }} caractères."),
                ],
            ])
            ->add('nbPages', IntegerType::class, [
                'label' => 'Nombre de pages',
                'attr' => ['min' => 1],
                'constraints' => [
                    new NotBlank(message: 'Le nombre de pages est obligatoire.'),
                    new Positive(message: 'Le nombre de pages doit être supérieur à zéro.'),
                ],
            ])
            ->add('nbExemplaires', IntegerType::class, [
                'label' => "Nombre d'exemplaires",
                'attr' => ['min' => 0],
                'constraints' => [
                    new NotBlank(message: "Le nombre d'exemplaires est obligatoire."),
                    new PositiveOrZero(message: "Le nombre d'exemplaires ne peut pas être négatif."),
                ],
            ])
            ->add('prix', MoneyType::class, [
                'label' => 'Prix',
                'currency' => 'TND', // affiche "TND" à côté du champ
                'constraints' => [
                    new NotBlank(message: 'Le prix est obligatoire.'),
                    new PositiveOrZero(message: 'Le prix ne peut pas être négatif.'),
                ],
            ])
            ->add('dateEdition', DateTimeType::class, [
                'label' => "Date d'édition",
                'widget' => 'single_text', // un seul champ date + heure
                'constraints' => [
                    new NotNull(message: "La date d'édition est obligatoire."),
                ],
            ])

            // Relation ManyToOne -> liste déroulante
            ->add('editeur', EntityType::class, [
                'class' => Editeur::class,
                'choice_label' => 'nomEditeur',
                'label' => 'Éditeur',
                'placeholder' => '-- Choisir un éditeur --',
                'constraints' => [
                    new NotNull(message: "L'éditeur est obligatoire."),
                ],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'designation',
                'label' => 'Catégorie',
                'placeholder' => '-- Choisir une catégorie --',
                'constraints' => [
                    new NotNull(message: 'La catégorie est obligatoire.'),
                ],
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
                'constraints' => [
                    new Count(min: 1, minMessage: 'Sélectionnez au moins un auteur.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Livre::class,
        ]);
    }
}