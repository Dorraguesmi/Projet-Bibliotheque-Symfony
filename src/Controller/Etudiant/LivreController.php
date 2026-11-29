<?php

namespace App\Controller\Etudiant;

use App\Form\LivreFiltreType;
use App\Repository\LivreRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
class LivreController extends AbstractController
{
    #[Route('/livres', name: 'etudiant_livre_index')]
    public function index(
        Request $request,
        LivreRepository $livreRepository,
        ReservationService $reservationService
    ): Response {
        $form = $this->createForm(LivreFiltreType::class);
        $form->handleRequest($request);

        $filtres = $form->isSubmitted() ? $form->getData() : [];

        $livres = $livreRepository->rechercher(
            $filtres['categorie'] ?? null,
            $filtres['auteur'] ?? null,
            $filtres['editeur'] ?? null,
            $filtres['motCle'] ?? null,
        );

        return $this->render('etudiant/livre/index.html.twig', [
            'form' => $form,
            'livres' => $livres,
            'etats' => $reservationService->livresIndisponibles(),
            'filtre_actif' => $form->isSubmitted() && count(array_filter($filtres)) > 0,
        ]);
    }
}
