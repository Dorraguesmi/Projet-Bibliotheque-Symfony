<?php

namespace App\Controller;

use App\Ai\RecommendationAgent;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant/assistant')]
class AssistantController extends AbstractController
{
    private const CLE_SESSION = 'assistant_historique';

    #[Route('', name: 'assistant_index', methods: ['GET', 'POST'])]
    public function index(Request $request, RecommendationAgent $assistant, LoggerInterface $logger): Response
    {
        $session = $request->getSession();
        $historique = $session->get(self::CLE_SESSION, []);

        if ($request->isMethod('POST')) {
            // Protection CSRF
            if (!$this->isCsrfTokenValid('assistant', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $question = trim((string) $request->request->get('question'));
            if ($question === '' || mb_strlen($question) > 500) {
                $this->addFlash('warning', 'Écrivez une question de 500 caractères maximum.');

                return $this->redirectToRoute('assistant_index');
            }

            try {
                $resultat = $assistant->repondre($question, $historique);

                $historique[] = ['role' => 'user', 'content' => $question];
                $historique[] = [
                    'role' => 'assistant',
                    'content' => $resultat['reponse'],
                    'livres' => $resultat['livres'],
                ];

                // On garde les 20 derniers messages
                $session->set(self::CLE_SESSION, array_slice($historique, -20));
            } catch (\Throwable $e) {
                $logger->error('Assistant IA : ' . $e->getMessage(), ['exception' => $e]);

                $message = "L'assistant n'a pas pu répondre. Vérifiez qu'Ollama est lancé.";
                if ($this->getParameter('kernel.debug')) {
                    $message .= ' Détail : ' . $e->getMessage();
                }
                $this->addFlash('danger', $message);
            }

            // Redirection : un rafraîchissement de la page ne renvoie pas la question
            return $this->redirectToRoute('assistant_index');
        }

        return $this->render('assistant/index.html.twig', [
            'historique' => $historique,
        ]);
    }

    #[Route('/nouvelle', name: 'assistant_reset', methods: ['POST'])]
    public function reset(Request $request): Response
    {
        if ($this->isCsrfTokenValid('assistant_reset', $request->request->get('_token'))) {
            $request->getSession()->remove(self::CLE_SESSION);
        }

        return $this->redirectToRoute('assistant_index');
    }
}