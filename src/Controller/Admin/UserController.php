<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/utilisateurs')]
class UserController extends AbstractController
{
    #[Route('', name: 'admin_user_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $q = trim((string) $request->query->get('q', ''));

        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->rechercher($q),
            'q' => $q,
        ]);
    }

    #[Route('/{id}', name: 'admin_user_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(
        User $user,
        ReservationRepository $reservationRepository,
        EmpruntRepository $empruntRepository
    ): Response {
        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
            'reservations' => $reservationRepository->findBy(
                ['user' => $user],
                ['dateReservation' => 'DESC']
            ),
            'emprunts' => $empruntRepository->findBy(
                ['user' => $user],
                ['dateEmprunt' => 'DESC']
            ),
        ]);
    }
}
