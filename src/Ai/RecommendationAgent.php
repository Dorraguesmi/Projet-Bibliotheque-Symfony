<?php

namespace App\Ai;

use App\Ai\Service\CollecteurRecommandations;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Agent de recommandation de livres :
 * reçoit la question de l'étudiant, laisse le modèle appeler les outils,
 * puis renvoie la réponse et les livres recommandés.
 */
final class RecommendationAgent
{
    // Nombre de messages précédents envoyés au modèle (mémoire de la conversation)
    private const MEMOIRE = 6;

    // 0.2 : réponses plus fiables, moins inventives
    private const TEMPERATURE = 0.2;

    public function __construct(
        #[Autowire(service: 'ai.agent.recommandation')]
        private AgentInterface $agent,
        private CollecteurRecommandations $collecteur,
    ) {
    }

    /**
     * @param array<int, array{role: string, content: string}> $historique messages précédents
     *
     * @return array{reponse: string, livres: array}
     */
    public function repondre(string $question, array $historique = []): array
    {
        // Un modèle local peut être lent : on laisse jusqu'à 5 minutes
        set_time_limit(300);
        ini_set('default_socket_timeout', '300');

        // Reconstruction de la conversation (le prompt système est ajouté par ai.yaml)
        $messages = [];
        foreach (array_slice($historique, -self::MEMOIRE) as $message) {
            $messages[] = $message['role'] === 'user'
                ? Message::ofUser($message['content'])
                : Message::ofAssistant($message['content']);
        }
        $messages[] = Message::ofUser($question);

        $this->collecteur->vider();

        // L'agent appelle lui-même les outils dont il a besoin, puis répond.
        // La température est passée ici (et non dans ai.yaml) à cause du pont Ollama.
        $reponse = (string) $this->agent->call(new MessageBag(...$messages), [
            'temperature' => self::TEMPERATURE,
        ])->getContent();

        return [
            'reponse' => trim($reponse),
            'livres' => $this->collecteur->livresCites($reponse),
        ];
    }
}