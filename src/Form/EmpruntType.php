<?php

namespace App\Form;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Formulaire de création d'un emprunt.
 *
 * Il ne propose que les réservations au statut EN_ATTENTE. Le service
 * EmpruntService vérifie de nouveau la règle métier côté serveur.
 */
class EmpruntType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('reservation', EntityType::class, [
            'class' => Reservation::class,
            'label' => 'Réservation en attente',
            'placeholder' => '-- Choisir une réservation en attente --',
            'choice_label' => function (Reservation $reservation): string {
                return sprintf(
                    '#%d — %s — %s (%s)',
                    $reservation->getId() ?? 0,
                    $reservation->getLivre()?->getTitre() ?? 'Livre inconnu',
                    $reservation->getUser()?->getNom() ?? 'Étudiant inconnu',
                    $reservation->getDateReservation()?->format('d/m/Y H:i') ?? '—'
                );
            },
            'query_builder' => static function (ReservationRepository $repository) {
                return $repository->createQueryBuilder('r')
                    ->andWhere('r.statut = :statut')
                    ->setParameter('statut', Reservation::EN_ATTENTE)
                    ->orderBy('r.dateReservation', 'ASC');
            },
            'constraints' => [
                new NotBlank(message: 'Veuillez sélectionner une réservation en attente.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
