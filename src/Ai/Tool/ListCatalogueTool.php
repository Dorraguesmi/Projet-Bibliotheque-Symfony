<?php

namespace App\Ai\Tool;

use App\Ai\Service\CollecteurRecommandations;
use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    'lister_catalogue',
    "Liste les NOMS des catégories (avec leur nombre de livres), des auteurs et des éditeurs. Ne renvoie AUCUN livre ni aucun titre : pour trouver les livres d'un auteur, d'une catégorie ou d'un éditeur, utiliser rechercher_livres."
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
            'noms_des_categories' => $categories,
            'noms_des_auteurs' => $auteurs,
            'noms_des_editeurs' => $editeurs,
        ];
    }
}