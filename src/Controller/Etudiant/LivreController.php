<?php

namespace App\Controller\Etudiant;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
class LivreController extends AbstractController
{
    #[Route('/livres', name: 'etudiant_livre_index')]
    public function index(): Response
    {
        return $this->render('a_faire.html.twig', [
            'titre' => 'Catalogue des livres',
            'partie' => 'Partie 2',
        ]);
    }
}