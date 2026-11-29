<?php

namespace App\Service;

use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;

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
        // Livres avec une réservation en attente
        $reserves = $this->em->createQuery(
            'SELECT IDENTITY(r.livre) FROM App\Entity\Reservation r WHERE r.statut = :statut'
        )
            ->setParameter('statut', Reservation::EN_ATTENTE)
            ->getSingleColumnResult();

        // Livres avec un emprunt non retourné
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
}
