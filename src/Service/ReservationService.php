<?php

namespace App\Service;

use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Types\Types;

class ReservationService
{
    public const RESERVE = 'reserve';
    public const EMPRUNTE = 'emprunte';

    public function __construct(private EntityManagerInterface $em) {}

    /**
     * Renvoie [idLivre => 'reserve' | 'emprunte'] pour les livres NON disponibles.
     * Un livre absent du tableau est disponible.
     */
    public function livresIndisponibles(): array
    {
        $reserves = $this->em->createQuery(
            'SELECT IDENTITY(r.livre) FROM App\Entity\Reservation r WHERE r.statut = :statut'
        )
            ->setParameter('statut', Reservation::EN_ATTENTE)
            ->getSingleColumnResult();

        $empruntes = $this->em->createQuery(
            'SELECT IDENTITY(e.livre) FROM App\Entity\Emprunt e WHERE e.dateRetour IS NULL'
        )->getSingleColumnResult();

        $etats = [];
        foreach ($reserves as $id) {
            $etats[(int) $id] = self::RESERVE;
        }
        // "emprunté" est prioritaire sur "réservé"
        foreach ($empruntes as $id) {
            $etats[(int) $id] = self::EMPRUNTE;
        }

        return $etats;
    }

    /**
     * Règle commune : disponible = aucune réservation EN_ATTENTE
     * et aucun emprunt non retourné pour ce livre.
     */
    public function estDisponible(Livre $livre): bool
    {
        $nbReservations = (int) $this->em->createQuery(
            'SELECT COUNT(r.id) FROM App\Entity\Reservation r
             WHERE r.livre = :livre AND r.statut = :statut'
        )
            ->setParameter('livre', $livre)
            ->setParameter('statut', Reservation::EN_ATTENTE)
            ->getSingleScalarResult();

        $nbEmprunts = (int) $this->em->createQuery(
            'SELECT COUNT(e.id) FROM App\Entity\Emprunt e
             WHERE e.livre = :livre AND e.dateRetour IS NULL'
        )
            ->setParameter('livre', $livre)
            ->getSingleScalarResult();

        return $nbReservations === 0 && $nbEmprunts === 0;
    }

    /**
     * Crée une réservation EN_ATTENTE.
     *
     * @throws \DomainException si le livre n'est plus disponible
     */
    public function reserver(User $user, Livre $livre): Reservation
    {
        if (!$this->estDisponible($livre)) {
            throw new \DomainException("Ce livre n'est plus disponible.");
        }

        $reservation = new Reservation();
        $reservation->setUser($user)
            ->setLivre($livre)
            ->setStatut(Reservation::EN_ATTENTE);

        $this->em->persist($reservation);
        $this->em->flush();

        return $reservation;
    }

    /**
     * Annulation par l'étudiant (seulement ses réservations EN_ATTENTE).
     *
     * @throws \DomainException
     */
    public function annuler(Reservation $reservation, User $user): void
    {
        if ($reservation->getUser() !== $user) {
            throw new \DomainException("Cette réservation ne vous appartient pas.");
        }
        if ($reservation->getStatut() !== Reservation::EN_ATTENTE) {
            throw new \DomainException("Seule une réservation en attente peut être annulée.");
        }

        $reservation->setStatut(Reservation::ANNULEE);
        $this->em->flush();
    }
    /**
     * Annule les réservations EN_ATTENTE de plus de 24 h.
     *
     * @return int nombre de réservations annulées
     */
    public function expirerReservations(): int
    {
        $limite = new \DateTimeImmutable('-24 hours');

        return (int) $this->em->createQuery(
            'UPDATE App\Entity\Reservation r
             SET r.statut = :annulee
             WHERE r.statut = :attente AND r.dateReservation < :limite'
        )
            ->setParameter('annulee', Reservation::ANNULEE)
            ->setParameter('attente', Reservation::EN_ATTENTE)
            ->setParameter('limite', $limite, Types::DATETIME_IMMUTABLE)
            ->execute();
    }
}
