<?php

namespace App\Ai\Service;

use App\Entity\Auteur;
use App\Entity\Livre;

/**
 * Garde en mémoire, le temps d'une question :
 * - les livres trouvés par les outils (pour afficher les cartes « Réserver ») ;
 * - le nombre d'appels d'outils (pour vérifier que l'IA a bien consulté le catalogue).
 */
final class CollecteurRecommandations
{
    // Ressemblance minimale (en %) pour considérer qu'un titre cité correspond à un vrai titre
    private const SEUIL_SIMILARITE = 80;

    /** @var array<int, array<string, mixed>> fiches indexées par id du livre */
    private array $fiches = [];

    private int $appelsOutils = 0;

    public function vider(): void
    {
        $this->fiches = [];
        $this->appelsOutils = 0;
    }

    /**
     * Appelé au début de chaque outil.
     */
    public function noterAppel(): void
    {
        $this->appelsOutils++;
    }

    public function nombreAppels(): int
    {
        return $this->appelsOutils;
    }

    /**
     * Enregistre un livre trouvé par un outil et renvoie sa fiche (données simples).
     *
     * @param array{disponible: bool, statut: string, detail: ?string} $statut
     */
    public function ajouter(Livre $livre, array $statut): array
    {
        $auteurs = array_map(
            fn (Auteur $a) => $a->getPrenom() . ' ' . $a->getNom(),
            $livre->getAuteurs()->toArray()
        );

        $fiche = [
            'id' => $livre->getId(),
            'titre' => $livre->getTitre(),
            'auteurs' => implode(', ', $auteurs),
            'categorie' => $livre->getCategorie()?->getDesignation(),
            'editeur' => $livre->getEditeur()?->getNomEditeur(),
            'annee' => $livre->getDateEdition()?->format('Y'),
            'disponible' => $statut['disponible'],
            'statut' => $statut['statut'],
        ];

        $this->fiches[$livre->getId()] = $fiche;

        return $fiche;
    }

    /**
     * Analyse la réponse de l'IA :
     * 1. corrige les titres légèrement déformés (ex : « sérénité » au lieu de « sécurité ») ;
     * 2. renvoie les livres cités, dans l'ordre où ils apparaissent dans la réponse.
     *
     * @return array{reponse: string, livres: array}
     */
    public function analyserReponse(string $reponse, int $max = 6): array
    {
        // 1. Titres écrits entre guillemets : " ", « » ou “ ”
        preg_match_all('/["«“]\s*([^"»”]{5,150}?)\s*["»”]/u', $reponse, $correspondances);

        foreach (array_unique($correspondances[1]) as $titreCite) {
            $fiche = $this->ficheLaPlusProche($titreCite);

            // Titre reconnu mais déformé : on le remplace par le vrai titre
            if ($fiche !== null && $titreCite !== $fiche['titre']) {
                $reponse = str_replace($titreCite, $fiche['titre'], $reponse);
            }
        }

        // 2. Livres dont le titre (corrigé) apparaît dans la réponse, avec leur position
        $positions = [];
        foreach ($this->fiches as $id => $fiche) {
            $position = mb_stripos($reponse, $fiche['titre']);
            if ($position !== false) {
                $positions[$id] = $position;
            }
        }
        asort($positions);

        $livres = [];
        foreach (array_keys($positions) as $id) {
            $livres[] = $this->fiches[$id];
        }

        // 3. Aucun titre reconnu : on garde les 3 premiers livres trouvés par les outils
        if ($livres === []) {
            $livres = array_values(array_slice($this->fiches, 0, 3, true));
        }

        return [
            'reponse' => $reponse,
            'livres' => array_slice($livres, 0, $max),
        ];
    }

    /**
     * Fiche dont le titre ressemble le plus au texte donné,
     * ou null si aucune ne dépasse le seuil de ressemblance.
     */
    private function ficheLaPlusProche(string $texte): ?array
    {
        $meilleureFiche = null;
        $meilleurScore = 0.0;

        foreach ($this->fiches as $fiche) {
            similar_text(mb_strtolower($texte), mb_strtolower($fiche['titre']), $pourcentage);

            if ($pourcentage > $meilleurScore) {
                $meilleurScore = $pourcentage;
                $meilleureFiche = $fiche;
            }
        }

        return $meilleurScore >= self::SEUIL_SIMILARITE ? $meilleureFiche : null;
    }
}