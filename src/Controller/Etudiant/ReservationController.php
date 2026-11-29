<?php

namespace App\Controller\Etudiant;

use App\Entity\Livre;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
class ReservationController extends AbstractController
{
    #[Route('/reservations', name: 'etudiant_reservation_index')]
    public function index(): Response
    {
        return $this->render('a_faire.html.twig', [
            'titre' => 'Mes réservations',
            'partie' => 'Partie 2',
        ]);
    }

    // GET : page de confirmation / POST : enregistre la réservation (partie 2)
    #[Route('/livre/{id}/reserver', name: 'etudiant_reservation_new', methods: ['GET', 'POST'])]
    public function new(Livre $livre): Response
    {
        return $this->render('a_faire.html.twig', [
            'titre' => 'Réserver : ' . $livre->getTitre(),
            'partie' => 'Partie 2',
        ]);
    }
}