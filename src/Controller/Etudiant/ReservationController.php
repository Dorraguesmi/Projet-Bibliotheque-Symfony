<?php

namespace App\Controller\Etudiant;

use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
class ReservationController extends AbstractController
{
    // ---------- Mes réservations ----------
    #[Route('/reservations', name: 'etudiant_reservation_index')]
    public function index(ReservationRepository $reservationRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('etudiant/reservation/index.html.twig', [
            'reservations' => $reservationRepository->findBy(
                ['user' => $user],
                ['dateReservation' => 'DESC']
            ),
        ]);
    }

    // ---------- Réserver ----------
    // GET : page de confirmation / POST : enregistre la réservation
    #[Route('/livre/{id}/reserver', name: 'etudiant_reservation_new', methods: ['GET', 'POST'])]
    public function new(Livre $livre, Request $request, ReservationService $service): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reserver' . $livre->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton de sécurité invalide, réessayez.');

                return $this->redirectToRoute('etudiant_livre_index');
            }

            try {
                $service->reserver($user, $livre);
                $this->addFlash('success', sprintf(
                    'Livre « %s » réservé. Sans emprunt dans les 24 h, la réservation sera annulée automatiquement.',
                    $livre->getTitre()
                ));

                return $this->redirectToRoute('etudiant_reservation_index');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->redirectToRoute('etudiant_livre_index');
            }
        }

        // GET : on n'affiche la confirmation que si le livre est disponible
        if (!$service->estDisponible($livre)) {
            $this->addFlash('warning', "Ce livre n'est pas disponible pour le moment.");

            return $this->redirectToRoute('etudiant_livre_index');
        }

        return $this->render('etudiant/reservation/new.html.twig', [
            'livre' => $livre,
        ]);
    }

    // ---------- Annuler ----------
    #[Route('/reservation/{id}/annuler', name: 'etudiant_reservation_cancel', methods: ['POST'])]
    public function cancel(Reservation $reservation, Request $request, ReservationService $service): RedirectResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('annuler' . $reservation->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, réessayez.');

            return $this->redirectToRoute('etudiant_reservation_index');
        }

        try {
            $service->annuler($reservation, $user);
            $this->addFlash('success', 'Réservation annulée.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('etudiant_reservation_index');
    }
}
