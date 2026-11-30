<?php

namespace App\Ai\Service;

use App\Entity\Livre;
use App\Entity\Reservation;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;

/**
 * Indique si un livre est disponible, réservé ou emprunté.
 * Lecture seule : ce service ne modifie jamais la base.
 */
final class DisponibiliteService
{
    public function __construct(
        private EmpruntRepository $emprunts,
        private ReservationRepository $reservations,
    ) {
    }

    /**
     * @return array{disponible: bool, statut: string, detail: ?string}
     */
    public function statut(Livre $livre): array
    {
        // 1. Emprunt en cours (livre pas encore rendu) ?
        $emprunt = $this->emprunts->findOneBy(['livre' => $livre, 'dateRetour' => null]);
        if ($emprunt !== null) {
            return [
                'disponible' => false,
                'statut' => 'emprunté',
                'detail' => 'Retour prévu le ' . $emprunt->getDateRetourPrevue()->format('d/m/Y'),
            ];
        }

        // 2. Réservation en attente de moins de 24 h ?
        $reservation = $this->reservations->createQueryBuilder('r')
            ->where('r.livre = :livre')
            ->andWhere('r.statut = :statut')
            ->andWhere('r.dateReservation > :limite')
            ->setParameter('livre', $livre)
            ->setParameter('statut', Reservation::EN_ATTENTE)
            ->setParameter('limite', new \DateTimeImmutable('-24 hours'))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($reservation !== null) {
            $liberation = $reservation->getDateReservation()->modify('+24 hours');

            return [
                'disponible' => false,
                'statut' => 'réservé',
                'detail' => 'Réservé ; libéré le ' . $liberation->format('d/m/Y à H:i') . " s'il n'est pas emprunté",
            ];
        }

        // 3. Sinon : disponible
        return ['disponible' => true, 'statut' => 'disponible', 'detail' => null];
    }
}