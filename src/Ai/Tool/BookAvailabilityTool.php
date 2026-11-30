<?php

namespace App\Ai\Tool;

use App\Ai\Service\CollecteurRecommandations;
use App\Ai\Service\DisponibiliteService;
use App\Repository\LivreRepository;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    'disponibilite_livre',
    "Indique si un livre précis est disponible, réservé ou emprunté. Utiliser l'identifiant (id) renvoyé par rechercher_livres, ou à défaut le titre."
)]
final class BookAvailabilityTool
{
    public function __construct(
        private LivreRepository $livres,
        private DisponibiliteService $disponibilite,
        private CollecteurRecommandations $collecteur,
    ) {
    }

    /**
     * @param int|null    $livreId Identifiant du livre (champ "id" renvoyé par rechercher_livres)
     * @param string|null $titre   Titre ou partie du titre, si l'identifiant n'est pas connu
     */
    public function __invoke(?int $livreId = null, ?string $titre = null): array
    {
        $this->collecteur->noterAppel();

        $livre = $livreId ? $this->livres->find($livreId) : null;

        if ($livre === null && $titre) {
            $livre = $this->livres->createQueryBuilder('l')
                ->where('l.titre LIKE :titre')
                ->setParameter('titre', '%' . $titre . '%')
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
        }

        if ($livre === null) {
            return ['trouve' => false, 'message' => 'Aucun livre ne correspond à cette demande.'];
        }

        $statut = $this->disponibilite->statut($livre);
        $fiche = $this->collecteur->ajouter($livre, $statut);

        return ['trouve' => true] + $fiche + ['detail' => $statut['detail']];
    }
}