<?php

namespace App\Controller\Admin;

use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use App\Repository\EmpruntRepository;
use App\Repository\LivreRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function index(
        LivreRepository $livreRepository,
        CategorieRepository $categorieRepository,
        AuteurRepository $auteurRepository,
        EditeurRepository $editeurRepository,
        UserRepository $userRepository,
        EmpruntRepository $empruntRepository,
        ReservationRepository $reservationRepository
    ): Response {
        $empruntsEnCours = $empruntRepository->countEnCours();

        $stats = [
            [
                'label' => 'Livres',
                'value' => $livreRepository->count([]),
                'icon' => 'fa-book',
                'color' => 'sky',
            ],
            [
                'label' => 'Catégories',
                'value' => $categorieRepository->count([]),
                'icon' => 'fa-layer-group',
                'color' => 'teal',
            ],
            [
                'label' => 'Auteurs',
                'value' => $auteurRepository->count([]),
                'icon' => 'fa-feather-pointed',
                'color' => 'violet',
            ],
            [
                'label' => 'Éditeurs',
                'value' => $editeurRepository->count([]),
                'icon' => 'fa-building',
                'color' => 'amber',
            ],
            [
                'label' => 'Utilisateurs',
                'value' => $userRepository->count([]),
                'icon' => 'fa-users',
                'color' => 'indigo',
            ],
            [
                'label' => 'Emprunts en cours',
                'value' => $empruntsEnCours,
                'icon' => 'fa-arrow-right-arrow-left',
                'color' => 'rose',
            ],
            [
                'label' => 'Livres non retournés',
                'value' => $empruntsEnCours,
                'icon' => 'fa-clock-rotate-left',
                'color' => 'amber',
            ],
            [
                'label' => 'Retours enregistrés',
                'value' => $empruntRepository->countRetournes(),
                'icon' => 'fa-circle-check',
                'color' => 'green',
            ],
        ];

        $empruntsRecents = $empruntRepository->findBy([], ['dateEmprunt' => 'DESC'], 5);
        $reservationsEnAttente = array_slice($reservationRepository->findEnAttente(), 0, 5);

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'empruntsEnRetard' => $empruntRepository->countEnRetard(),
            'reservationsEnAttente' => $reservationRepository->countEnAttente(),
            'empruntsRecents' => $empruntsRecents,
            'dernieresReservations' => $reservationsEnAttente,
        ]);
    }
}
