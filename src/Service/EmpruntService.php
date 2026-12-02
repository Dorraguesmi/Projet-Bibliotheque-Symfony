<?php

namespace App\Service;

use App\Entity\Emprunt;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Logique métier des emprunts et des retours.
 *
 * Règle fondamentale : un emprunt ne peut être créé qu'à partir d'une
 * réservation au statut EN_ATTENTE. Cette réservation passe alors CONVERTIE.
 */
class EmpruntService
{
    public const DUREE_EMPRUNT_JOURS = 14;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * Enregistre un emprunt à partir d'une réservation EN_ATTENTE.
     *
     * L'emprunt et le passage de la réservation au statut CONVERTIE sont
     * réalisés dans une même transaction : en cas d'échec, rien n'est modifié.
     *
     * @throws \DomainException si la réservation n'est pas admissible
     */
    public function enregistrerEmprunt(Reservation $reservation): Emprunt
    {
        if ($reservation->getId() === null) {
            throw new \DomainException("La réservation sélectionnée est invalide.");
        }

        if ($reservation->getStatut() !== Reservation::EN_ATTENTE) {
            throw new \DomainException(sprintf(
                "Impossible d'enregistrer cet emprunt : la réservation n'est pas en attente (statut : %s).",
                $reservation->getStatut()
            ));
        }

        $livre = $reservation->getLivre();
        $user = $reservation->getUser();

        if ($livre === null || $user === null) {
            throw new \DomainException("Impossible d'enregistrer cet emprunt : réservation incomplète.");
        }

        $existant = $this->em->getRepository(Emprunt::class)->findOneBy([
            'reservation' => $reservation,
        ]);

        if ($existant !== null) {
            throw new \DomainException("Impossible d'enregistrer cet emprunt : un emprunt existe déjà pour cette réservation.");
        }

        $maintenant = new \DateTimeImmutable();

        $emprunt = (new Emprunt())
            ->setUser($user)
            ->setLivre($livre)
            ->setReservation($reservation)
            ->setDateEmprunt($maintenant)
            ->setDateRetourPrevue($maintenant->modify('+' . self::DUREE_EMPRUNT_JOURS . ' days'));

        $this->em->wrapInTransaction(function () use ($reservation, $emprunt): void {
            $reservation->setStatut(Reservation::CONVERTIE);
            $this->em->persist($emprunt);
        });

        return $emprunt;
    }

    /**
     * Enregistre le retour d'un emprunt en renseignant dateRetour.
     *
     * @throws \DomainException si l'emprunt est déjà retourné
     */
    public function enregistrerRetour(Emprunt $emprunt): void
    {
        if ($emprunt->getId() === null) {
            throw new \DomainException("L'emprunt sélectionné est invalide.");
        }

        if ($emprunt->getDateRetour() !== null) {
            throw new \DomainException("Impossible d'enregistrer le retour : ce livre a déjà été retourné.");
        }

        $emprunt->setDateRetour(new \DateTimeImmutable());
        $this->em->flush();
    }
}
