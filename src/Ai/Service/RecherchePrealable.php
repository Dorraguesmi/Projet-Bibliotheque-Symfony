<?php

namespace App\Ai\Service;

use App\Ai\Tool\SearchBooksTool;
use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;

/**
 * Recherche préalable (principe du RAG) :
 * si la question cite un auteur, une catégorie ou un éditeur qui existe dans la base,
 * le code interroge lui-même le catalogue, sans dépendre du choix d'outil du modèle.
 */
final class RecherchePrealable
{
    // Nombre maximum de livres renvoyés par la recherche préalable
    private const LIMITE = 10;

    public function __construct(
        private AuteurRepository $auteurs,
        private CategorieRepository $categories,
        private EditeurRepository $editeurs,
        private SearchBooksTool $rechercheLivres,
    ) {
    }

    /**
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
     * Vrai si $texte contient $mot comme mot entier (majuscules et accents gérés).
     * Ex : « Roux » ne correspond pas à « rouge ».
     */
    private function contient(string $texte, string $mot): bool
    {
        $mot = trim($mot);
        if (mb_strlen($mot) < 3) {
            return false;
        }

        $motif = '/(?<![\p{L}\p{N}])' . preg_quote($mot, '/') . '(?![\p{L}\p{N}])/iu';

        return preg_match($motif, $texte) === 1;
    }
}