<?php

namespace App\Ai;

use App\Ai\Service\CollecteurRecommandations;
use App\Ai\Service\RecherchePrealable;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Agent de recommandation de livres :
 * reçoit la question de l'étudiant, laisse le modèle appeler les outils,
 * puis renvoie la réponse et les livres recommandés.
 *
 * Fiabilité :
 * - recherche préalable : si la question cite un auteur, une catégorie ou un éditeur,
 *   le code cherche lui-même les livres et les donne au modèle (principe du RAG) ;
 * - « le premier », « le dernier »… : le code retrouve le livre dans la réponse précédente ;
 * - une réponse donnée sans consulter le catalogue n'est jamais affichée ;
 * - les titres légèrement déformés par le modèle sont remplacés par les vrais titres ;
 * - le résumé final (disponibles / indisponibles) est calculé par le code, pas par le modèle.
 */
final class RecommendationAgent
{
    // Nombre de messages précédents envoyés au modèle (mémoire de la conversation)
    private const MEMOIRE = 6;

    // 0.2 : réponses plus fiables, moins inventives
    private const TEMPERATURE = 0.2;

    // Nombre maximum de cartes de livres affichées sous une réponse
    private const MAX_CARTES = 20;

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

    // Format de réponse pour une liste de livres (recherche préalable)
    private const FORMAT_LISTE = "Réponds en français. Commence par une courte phrase d'introduction. "
        . "Présente ensuite TOUS les livres de la liste, sans en oublier aucun, un par ligne, "
        . "en respectant EXACTEMENT ce modèle de ligne :\n"
        . "- \"Titre exact du livre\" : Catégorie, disponible\n"
        . "(remplace « disponible » par « réservé » ou « emprunté » si besoin). "
        . "N'utilise ni crochets, ni numéros, ni guillemets autour de la catégorie. "
        . "N'ajoute aucun livre qui n'est pas dans la liste. "
        . "N'écris RIEN après la liste : pas de conclusion, pas de résumé. "
        . "S'il n'y a aucun livre, dis-le honnêtement et propose une autre recherche.";

    // Format de réponse pour un seul livre désigné (« le premier », « le dernier »…)
    private const FORMAT_LIVRE = "Réponds en français, en une ou deux phrases : "
        . "rappelle le titre exact du livre entre guillemets, puis indique s'il est disponible, réservé ou emprunté "
        . "(avec la date indiquée dans « detail » s'il y en a une). "
        . "Ne parle d'aucun autre livre.";

    public function __construct(
        #[Autowire(service: 'ai.agent.recommandation')]
        private AgentInterface $agent,
        private CollecteurRecommandations $collecteur,
        private RecherchePrealable $recherchePrealable,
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

        $this->collecteur->vider();

        // Recherche préalable :
        // 1. auteur, catégorie ou éditeur cité dans la question ;
        // 2. sinon, livre désigné par sa position (« le premier », « le dernier »…).
        $resultats = $this->recherchePrealable->rechercher($question);
        $livreDesigne = $resultats === null
            ? $this->recherchePrealable->livreDesigne($question, $historique)
            : null;

        if ($resultats !== null) {
            $questionEnrichie = $question . $this->contexteListe($resultats);
        } elseif ($livreDesigne !== null) {
            $questionEnrichie = $question . $this->contexteLivre($livreDesigne);
        } else {
            $questionEnrichie = $question;
        }

        // 1er essai
        $reponse = $this->appeler($questionEnrichie, $historique);

        // 2e essai : aucun outil appelé et pas de recherche préalable, on insiste
        if ($this->collecteur->nombreAppels() === 0) {
            $reponse = $this->appeler($questionEnrichie . self::CONSIGNE_OUTILS, $historique);
        }

        // Toujours aucune consultation du catalogue : on n'affiche pas une réponse non vérifiée
        if ($this->collecteur->nombreAppels() === 0) {
            return ['reponse' => self::REPONSE_SANS_CATALOGUE, 'livres' => []];
        }

        // Liste de livres : on remplace la fin écrite par le modèle
        // par un résumé calculé à partir des vraies données
        if ($resultats !== null && $resultats['nombre'] > 0) {
            $reponse = $this->couperApresLaListe($reponse) . "\n\n" . $this->resumeDisponibilite($resultats['livres']);
        }

        // Correction des titres déformés + livres cités pour les cartes
        return $this->collecteur->analyserReponse($reponse, self::MAX_CARTES);
    }

    /**
     * Texte ajouté à la question : les livres trouvés par la recherche préalable.
     */
    private function contexteListe(array $resultats): string
    {
        $champs = array_flip(['titre', 'auteurs', 'categorie', 'editeur', 'annee', 'statut']);
        $livres = array_map(
            fn (array $livre) => array_intersect_key($livre, $champs),
            $resultats['livres']
        );

        return "\n\n[Résultats du catalogue pour cette question : " . $resultats['nombre'] . " livre(s) "
            . json_encode($livres, JSON_UNESCAPED_UNICODE) . "]\n"
            . self::FORMAT_LISTE;
    }

    /**
     * Texte ajouté à la question : le livre désigné par l'étudiant et sa disponibilité réelle.
     */
    private function contexteLivre(array $livre): string
    {
        $champs = array_flip(['titre', 'auteurs', 'categorie', 'statut', 'detail']);

        return "\n\n[Livre désigné par l'étudiant, d'après la réponse précédente : "
            . json_encode(array_intersect_key($livre, $champs), JSON_UNESCAPED_UNICODE) . "]\n"
            . self::FORMAT_LIVRE;
    }

    /**
     * Supprime tout ce que le modèle a écrit après la dernière ligne de la liste
     * (lignes commençant par un tiret ou une puce).
     */
    private function couperApresLaListe(string $reponse): string
    {
        $lignes = preg_split('/\R/u', $reponse);

        $derniereLigneDeListe = null;
        foreach ($lignes as $numero => $ligne) {
            if (preg_match('/^\s*[-–—•*]\s+/u', $ligne)) {
                $derniereLigneDeListe = $numero;
            }
        }

        // Pas de liste trouvée : on garde la réponse telle quelle
        if ($derniereLigneDeListe === null) {
            return $reponse;
        }

        return rtrim(implode("\n", array_slice($lignes, 0, $derniereLigneDeListe + 1)));
    }

    /**
     * Phrase de résumé calculée à partir des données réelles
     * (ex : « En résumé : 5 livres disponibles et 2 indisponibles (réservés ou empruntés). »).
     */
    private function resumeDisponibilite(array $livres): string
    {
        $disponibles = count(array_filter($livres, fn (array $livre) => $livre['disponible']));
        $indisponibles = count($livres) - $disponibles;

        if ($indisponibles === 0) {
            return $disponibles === 1
                ? 'Ce livre est disponible : vous pouvez le réserver ci-dessous.'
                : 'Ces ' . $disponibles . ' livres sont tous disponibles : vous pouvez les réserver ci-dessous.';
        }

        if ($disponibles === 0) {
            return $indisponibles === 1
                ? "Ce livre est actuellement indisponible (réservé ou emprunté)."
                : 'Ces ' . $indisponibles . ' livres sont actuellement indisponibles (réservés ou empruntés).';
        }

        return 'En résumé : '
            . $disponibles . ' livre' . ($disponibles > 1 ? 's' : '') . ' disponible' . ($disponibles > 1 ? 's' : '')
            . ' et '
            . $indisponibles . ' indisponible' . ($indisponibles > 1 ? 's' : '')
            . ' (réservé' . ($indisponibles > 1 ? 's' : '') . ' ou emprunté' . ($indisponibles > 1 ? 's' : '') . ').';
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

        // La température est passée ici (et non dans ai.yaml) à cause du pont Ollama
        $reponse = $this->agent->call(new MessageBag(...$messages), [
            'temperature' => self::TEMPERATURE,
        ])->getContent();

        return trim((string) $reponse);
    }
}