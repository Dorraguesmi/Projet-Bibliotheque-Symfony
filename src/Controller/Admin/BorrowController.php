<?php

namespace App\Controller\Admin;

use App\Entity\Emprunt;
use App\Entity\Reservation;
use App\Form\EmpruntType;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;
use App\Service\EmpruntService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/emprunt')]
class BorrowController extends AbstractController
{
    #[Route('', name: 'admin_emprunt_index', methods: ['GET'])]
    public function index(Request $request, EmpruntRepository $empruntRepository): Response
    {
        $filtre = (string) $request->query->get('filtre', 'tous');

        $emprunts = match ($filtre) {
            'en_cours' => $empruntRepository->findEnCours(),
            'retard' => $empruntRepository->findEnRetard(),
            'retournes' => $empruntRepository->findRetournes(),
            default => $empruntRepository->findBy([], ['dateEmprunt' => 'DESC']),
        };

        return $this->render('admin/emprunt/index.html.twig', [
            'emprunts' => $emprunts,
            'filtre' => $filtre,
        ]);
    }

    #[Route('/nouveau', name: 'admin_emprunt_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EmpruntService $empruntService,
        ReservationRepository $reservationRepository
    ): Response {
        $form = $this->createForm(EmpruntType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Reservation $reservation */
            $reservation = $form->get('reservation')->getData();

            try {
                $empruntService->enregistrerEmprunt($reservation);
                $this->addFlash('success', sprintf(
                    'Emprunt enregistré pour « %s » (étudiant : %s). La réservation est désormais convertie.',
                    $reservation->getLivre()?->getTitre() ?? 'livre inconnu',
                    $reservation->getUser()?->getNom() ?? 'étudiant inconnu'
                ));

                return $this->redirectToRoute('admin_emprunt_index');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('admin/emprunt/new.html.twig', [
            'form' => $form,
            'reservationsEnAttente' => $reservationRepository->countEnAttente(),
        ]);
    }

    #[Route('/retours', name: 'admin_emprunt_retours', methods: ['GET'])]
    public function retours(EmpruntRepository $empruntRepository): Response
    {
        return $this->render('admin/emprunt/retours.html.twig', [
            'emprunts' => $empruntRepository->findRetournes(),
        ]);
    }

    #[Route('/non-retournes', name: 'admin_emprunt_non_retournes', methods: ['GET'])]
    public function nonRetournes(EmpruntRepository $empruntRepository): Response
    {
        return $this->render('admin/emprunt/non_retournes.html.twig', [
            'emprunts' => $empruntRepository->findEnCours(),
        ]);
    }

    #[Route('/{id}', name: 'admin_emprunt_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Emprunt $emprunt): Response
    {
        return $this->render('admin/emprunt/show.html.twig', [
            'emprunt' => $emprunt,
            'dureeEmprunt' => EmpruntService::DUREE_EMPRUNT_JOURS,
        ]);
    }

    #[Route('/{id}/retour', name: 'admin_emprunt_retour', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function retour(
        Emprunt $emprunt,
        Request $request,
        EmpruntService $empruntService
    ): RedirectResponse {
        $from = (string) $request->request->get('from', 'index');

        if (!$this->isCsrfTokenValid('retour' . $emprunt->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, réessayez.');

            return $this->redirectToRoute(...$this->routeRetour($from, $emprunt));
        }

        try {
            $empruntService->enregistrerRetour($emprunt);
            $this->addFlash('success', sprintf(
                'Retour enregistré pour « %s » le %s.',
                $emprunt->getLivre()?->getTitre() ?? 'livre inconnu',
                $emprunt->getDateRetour()?->format('d/m/Y à H:i') ?? ''
            ));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute(...$this->routeRetour($from, $emprunt));
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function routeRetour(string $from, Emprunt $emprunt): array
    {
        return match ($from) {
            'non_retournes' => ['admin_emprunt_non_retournes', []],
            'show' => ['admin_emprunt_show', ['id' => $emprunt->getId()]],
            default => ['admin_emprunt_index', []],
        };
    }
}
