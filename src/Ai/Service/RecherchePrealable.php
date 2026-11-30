<?php

namespace App\Ai\Service;

use App\Ai\Tool\BookAvailabilityTool;
use App\Ai\Tool\SearchBooksTool;
use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;

/**
 * Recherche préalable (principe du RAG) : le code interroge lui-même le catalogue,
 * sans dépendre du choix d'outil du modèle, quand :
 * - la question cite un auteur, une catégorie ou un éditeur qui existe dans la base ;
 * - la question désigne un livre de la réponse précédente (« le premier », « le dernier »…).
 */
final class RecherchePrealable
{
    // Nombre maximum de livres renvoyés par la recherche préalable
    private const LIMITE = 20;

    // Mots qui désignent un livre par sa position dans la réponse précédente
    // (-1 = le dernier de la liste)
    private const ORDINAUX = [
        'premier' => 0, 'première' => 0, '1er' => 0, '1re' => 0,
        'deuxième' => 1, 'second' => 1, 'seconde' => 1, '2e' => 1,
        'troisième' => 2, '3e' => 2,
        'quatrième' => 3, '4e' => 3,
        'cinquième' => 4, '5e' => 4,
        'dernier' => -1, 'dernière' => -1,
    ];

    public function __construct(
        private AuteurRepository $auteurs,
        private CategorieRepository $categories,
        private EditeurRepository $editeurs,
        private SearchBooksTool $rechercheLivres,
        private BookAvailabilityTool $disponibiliteLivre,
    ) {
    }

    /**
     * Recherche par auteur, catégorie ou éditeur cité dans la question.
     *
     * @return array{nombre: int, livres: array}|null null si la question ne cite rien de connu
     */
    public function rechercher(string $question): ?array
    {
        $filtres = [];

        // Auteur : nom de famille cité dans la question (ex : « Potencier »)
        foreach ($this->auteurs->findAll() as $auteur) {
            if ($this->contient($question, (string) $auteur->getNom())) {
                $filtres['auteur'] = $auteur->getNom();
                break;
            }
        }

        // Catégorie : désignation citée dans la question (ex : « bases de données »)
        foreach ($this->categories->findAll() as $categorie) {
            if ($this->contient($question, (string) $categorie->getDesignation())) {
                $filtres['categorie'] = $categorie->getDesignation();
                break;
            }
        }

        // Éditeur : nom complet (« Éditions Moreno ») ou sans « Éditions » (« Moreno »)
        foreach ($this->editeurs->findAll() as $editeur) {
            $nomComplet = (string) $editeur->getNomEditeur();
            $nomCourt = preg_replace('/^[ÉéEe]ditions\s+/u', '', $nomComplet);

            if ($this->contient($question, $nomComplet) || $this->contient($question, $nomCourt)) {
                $filtres['editeur'] = $nomComplet;
                break;
            }
        }

        if ($filtres === []) {
            return null;
        }

        // On réutilise l'outil de recherche : les livres trouvés sont aussi
        // enregistrés dans le collecteur (cartes « Réserver » et garde-fou).
        return ($this->rechercheLivres)(
            categorie: $filtres['categorie'] ?? null,
            auteur: $filtres['auteur'] ?? null,
            editeur: $filtres['editeur'] ?? null,
            limite: self::LIMITE,
        );
    }

    /**
     * Livre désigné par sa position dans la réponse précédente
     * (ex : « Et le premier, est-il disponible ? »).
     *
     * @param array $historique conversation enregistrée en session
     *
     * @return array|null fiche du livre avec sa disponibilité réelle, ou null
     */
    public function livreDesigne(string $question, array $historique): ?array
    {
        // Dernière réponse de l'assistant qui contenait des livres
        $livresPrecedents = [];
        foreach (array_reverse($historique) as $message) {
            if (($message['role'] ?? '') === 'assistant' && !empty($message['livres'])) {
                $livresPrecedents = $message['livres'];
                break;
            }
        }

        if ($livresPrecedents === []) {
            return null;
        }

        foreach (self::ORDINAUX as $mot => $position) {
            if (!$this->contientMot($question, $mot)) {
                continue;
            }

            $index = $position === -1 ? count($livresPrecedents) - 1 : $position;
            $livre = $livresPrecedents[$index] ?? null;

            if ($livre === null) {
                return null;
            }

            // Disponibilité réelle (le livre a pu être réservé depuis la réponse précédente)
            $resultat = ($this->disponibiliteLivre)(livreId: $livre['id']);

            return $resultat['trouve'] ? $resultat : null;
        }

        return null;
    }

    /**
     * Comme contientMot(), mais ignore les mots de moins de 3 lettres
     * (évite les faux positifs sur les noms très courts).
     */
    private function contient(string $texte, string $mot): bool
    {
        return mb_strlen(trim($mot)) >= 3 && $this->contientMot($texte, $mot);
    }

    /**
     * Vrai si $texte contient $mot comme mot entier (majuscules et accents gérés).
     * Ex : « Roux » ne correspond pas à « rouge ».
     */
    private function contientMot(string $texte, string $mot): bool
    {
        $mot = trim($mot);
        if ($mot === '') {
            return false;
        }

        $motif = '/(?<![\p{L}\p{N}])' . preg_quote($mot, '/') . '(?![\p{L}\p{N}])/iu';

        return preg_match($motif, $texte) === 1;
    }
}