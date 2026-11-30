<?php

namespace App\Ai\Tool;

use App\Ai\Service\CollecteurRecommandations;
use App\Ai\Service\DisponibiliteService;
use App\Repository\LivreRepository;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    'rechercher_livres',
    'Recherche des livres dans le catalogue de la bibliothèque par mot-clé (thème), catégorie, auteur ou éditeur. Renvoie les livres trouvés avec leur identifiant et leur disponibilité.'
)]
final class SearchBooksTool
{
    // Nombre maximum de livres renvoyés par une recherche
    private const LIMITE_MAX = 10;

    public function __construct(
        private LivreRepository $livres,
        private DisponibiliteService $disponibilite,
        private CollecteurRecommandations $collecteur,
    ) {
    }

    /**
     * @param string|null $motCle    Thème ou mot cherché dans le titre, le résumé ou la catégorie (ex : "web", "réseaux", "roman")
     * @param string|null $categorie Nom ou partie du nom de la catégorie (ex : "Bases de données")
     * @param string|null $auteur    Nom ou prénom de l'auteur
     * @param string|null $editeur   Nom de l'éditeur
     * @param int         $limite    Nombre maximum de livres à renvoyer, entre 1 et 10
     */
    public function __invoke(
        ?string $motCle = null,
        ?string $categorie = null,
        ?string $auteur = null,
        ?string $editeur = null,
        int $limite = 10,
    ): array {
        $this->collecteur->noterAppel();

        $qb = $this->livres->createQueryBuilder('l')
            ->leftJoin('l.categorie', 'c')
            ->leftJoin('l.editeur', 'e')
            ->leftJoin('l.auteurs', 'a')
            ->distinct()
            ->orderBy('l.titre', 'ASC')
            ->setMaxResults(max(1, min(self::LIMITE_MAX, $limite)));

        if ($motCle) {
            $qb->andWhere('(l.titre LIKE :motCle OR l.resume LIKE :motCle OR c.designation LIKE :motCle)')
               ->setParameter('motCle', '%' . $motCle . '%');
        }
        if ($categorie) {
            $qb->andWhere('c.designation LIKE :categorie')
               ->setParameter('categorie', '%' . $categorie . '%');
        }
        if ($auteur) {
            $qb->andWhere("(a.nom LIKE :auteur OR a.prenom LIKE :auteur OR CONCAT(a.prenom, ' ', a.nom) LIKE :auteur)")
               ->setParameter('auteur', '%' . $auteur . '%');
        }
        if ($editeur) {
            $qb->andWhere('e.nomEditeur LIKE :editeur')
               ->setParameter('editeur', '%' . $editeur . '%');
        }

        $resultats = [];
        foreach ($qb->getQuery()->getResult() as $livre) {
            $fiche = $this->collecteur->ajouter($livre, $this->disponibilite->statut($livre));
            $fiche['resume'] = mb_substr($livre->getResume() ?? '', 0, 200);
            $resultats[] = $fiche;
        }

        return [
            'nombre' => count($resultats),
            'livres' => $resultats,
        ];
    }
}