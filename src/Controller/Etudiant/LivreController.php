<?php

namespace App\Controller\Etudiant;

use App\Repository\LivreRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
class LivreController extends AbstractController
{
    #[Route('/livres', name: 'etudiant_livre_index')]
    public function index(LivreRepository $livreRepository, ReservationService $reservationService): Response
    {
        return $this->render('etudiant/livre/index.html.twig', [
            'livres' => $livreRepository->rechercher(),
            'etats' => $reservationService->livresIndisponibles(),
        ]);
    }
}
