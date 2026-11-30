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
     * Livres dont le titre apparaît dans la réponse de l'IA.
     * Si l'IA a reformulé les titres, on garde les 3 premiers livres trouvés.
     */
    public function livresCites(string $reponse, int $max = 6): array
    {
        $cites = array_filter(
            $this->fiches,
            fn (array $fiche) => mb_stripos($reponse, $fiche['titre']) !== false
        );

        if ($cites === []) {
            $cites = array_slice($this->fiches, 0, 3, true);
        }

        return array_values(array_slice($cites, 0, $max, true));
    }
}