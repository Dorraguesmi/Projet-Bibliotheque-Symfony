<?php

namespace App\Ai\Tool;

use App\Ai\Service\CollecteurRecommandations;
use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    'lister_catalogue',
    "Liste les catégories (avec leur nombre de livres), les auteurs et les éditeurs du catalogue. À utiliser quand la demande est vague ou pour connaître les catégories existantes."
)]
final class ListCatalogueTool
{
    public function __construct(
        private CategorieRepository $categories,
        private AuteurRepository $auteurs,
        private EditeurRepository $editeurs,
        private CollecteurRecommandations $collecteur,
    ) {
    }

    public function __invoke(): array
    {
        $this->collecteur->noterAppel();

        $categories = [];
        foreach ($this->categories->findBy([], ['designation' => 'ASC']) as $categorie) {
            $categories[] = [
                'categorie' => $categorie->getDesignation(),
                'nombre_livres' => count($categorie->getLivres()),
            ];
        }

        $auteurs = [];
        foreach ($this->auteurs->findBy([], ['nom' => 'ASC'], 40) as $auteur) {
            $auteurs[] = $auteur->getPrenom() . ' ' . $auteur->getNom();
        }

        $editeurs = [];
        foreach ($this->editeurs->findBy([], ['nomEditeur' => 'ASC']) as $editeur) {
            $editeurs[] = $editeur->getNomEditeur();
        }

        return [
            'categories' => $categories,
            'auteurs' => $auteurs,
            'editeurs' => $editeurs,
        ];
    }
}