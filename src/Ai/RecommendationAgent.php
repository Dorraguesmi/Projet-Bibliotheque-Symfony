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
 *
 * Garde-fou : une réponse donnée sans consulter le catalogue (aucun outil appelé)
 * n'est jamais affichée, car elle pourrait contenir des livres inventés.
 */
final class RecommendationAgent
{
    // Nombre de messages précédents envoyés au modèle (mémoire de la conversation)
    private const MEMOIRE = 6;

    // 0.2 : réponses plus fiables, moins inventives
    private const TEMPERATURE = 0.2;

    // Messages de politesse : réponse directe, sans appeler le modèle
    private const POLITESSE = "/^(ok|okay|d['’]?accord|merci( beaucoup)?|super|parfait|très bien|cool|bonjour|salut|bonsoir|au revoir|bye)[\s!.?]*$/iu";

    private const REPONSE_POLITESSE = "Avec plaisir ! Dites-moi si vous cherchez un livre, un thème ou un auteur.";

    // Consigne ajoutée quand le modèle a répondu sans utiliser d'outil
    private const CONSIGNE_OUTILS = "\n\n(Consigne : tu ne connais pas les livres de cette bibliothèque. "
        . "Appelle d'abord un outil (rechercher_livres, lister_catalogue, disponibilite_livre ou regles_emprunt), "
        . "puis réponds uniquement à partir de son résultat.)";

    // Réponse affichée si le modèle refuse toujours d'utiliser les outils
    private const REPONSE_SANS_CATALOGUE = "Je ne peux répondre qu'à partir du catalogue de la bibliothèque. "
        . "Pouvez-vous reformuler votre demande en précisant un thème, une catégorie ou un auteur ?";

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
        // « d'accord », « merci », « bonjour »… : pas besoin du modèle
        if (preg_match(self::POLITESSE, trim($question))) {
            return ['reponse' => self::REPONSE_POLITESSE, 'livres' => []];
        }

        // Un modèle local peut être lent : on laisse jusqu'à 5 minutes
        set_time_limit(300);
        ini_set('default_socket_timeout', '300');

        // 1er essai : question normale
        $reponse = $this->appeler($question, $historique);

        // 2e essai : le modèle n'a appelé aucun outil, on insiste
        if ($this->collecteur->nombreAppels() === 0) {
            $reponse = $this->appeler($question . self::CONSIGNE_OUTILS, $historique);
        }

        // Toujours aucun outil : on n'affiche pas une réponse non vérifiée
        if ($this->collecteur->nombreAppels() === 0) {
            return ['reponse' => self::REPONSE_SANS_CATALOGUE, 'livres' => []];
        }

        return [
            'reponse' => $reponse,
            'livres' => $this->collecteur->livresCites($reponse),
        ];
    }

    /**
     * Envoie la conversation au modèle et renvoie sa réponse.
     */
    private function appeler(string $question, array $historique): string
    {
        // Reconstruction de la conversation (le prompt système est ajouté par ai.yaml)
        $messages = [];
        foreach (array_slice($historique, -self::MEMOIRE) as $message) {
            $messages[] = $message['role'] === 'user'
                ? Message::ofUser($message['content'])
                : Message::ofAssistant($message['content']);
        }
        $messages[] = Message::ofUser($question);

        $this->collecteur->vider();

        // La température est passée ici (et non dans ai.yaml) à cause du pont Ollama
        $reponse = $this->agent->call(new MessageBag(...$messages), [
            'temperature' => self::TEMPERATURE,
        ])->getContent();

        return trim((string) $reponse);
    }
}