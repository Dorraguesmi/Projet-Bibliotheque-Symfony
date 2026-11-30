<?php

namespace App\Ai\Tool;

use App\Ai\Service\CollecteurRecommandations;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    'regles_emprunt',
    "Renvoie le règlement de la bibliothèque : réservation, délai de 24 h, durée d'emprunt et retour des livres."
)]
final class BorrowRulesTool
{
    public function __construct(
        private CollecteurRecommandations $collecteur,
    ) {
    }

    public function __invoke(): array
    {
        $this->collecteur->noterAppel();

        return [
            'reservation_obligatoire' => "Un livre doit d'abord être réservé en ligne par l'étudiant. Un livre non réservé ne peut pas être emprunté.",
            'delai_24h' => "La réservation est annulée automatiquement si le livre n'est pas emprunté au guichet dans les 24 heures.",
            'emprunt' => "L'emprunt est enregistré par un agent de la bibliothèque, à partir de la réservation.",
            'duree_emprunt' => "La durée d'emprunt est de 14 jours.",
            'retour' => "Le livre est rendu à un agent, qui enregistre la date de retour.",
            'disponibilite' => "Un livre réservé ou emprunté n'est pas disponible pour les autres étudiants.",
        ];
    }
}