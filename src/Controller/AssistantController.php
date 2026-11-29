<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AssistantController extends AbstractController
{
    #[Route('/etudiant/assistant', name: 'assistant_index')]
    public function index(): Response
    {
        return $this->render('a_faire.html.twig', [
            'titre' => 'Assistant IA',
            'partie' => 'Partie 3',
        ]);
    }
}