<?php

namespace App\Repository;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    // =========================================================
    // EXERCICE 2 : constructeur de requêtes (QueryBuilder)
    // 'l' est un alias qui représente l'entité Livre
    // =========================================================

    // Question 1 : livres dont le prix est supérieur à x
    public function findByPrixSup($x)
    {
        return $this->createQueryBuilder('l')
            ->where('l.prix > :x')
            ->setParameter('x', $x)
            ->getQuery()
            ->getResult();
    }

    // Question 2 : prix > x ET nombre de pages < y
    public function findByPrixPages($x, $y)
    {
        return $this->createQueryBuilder('l')
            ->where('l.prix > :x')
            ->andWhere('l.nbPages < :y')
            ->setParameter('x', $x)
            ->setParameter('y', $y)
            ->getQuery()
            ->getResult();
    }

    // Question 3 : les 10 premiers livres
    public function findByPrixPages10($x, $y)
    {
        return $this->createQueryBuilder('l')
            ->where('l.prix > :x')
            ->andWhere('l.nbPages < :y')
            ->setParameter('x', $x)
            ->setParameter('y', $y)
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();
    }

    // Question 4 (et question 6, identique) : triés par prix décroissant
    public function findByPrixPagesTrie($x, $y)
    {
        return $this->createQueryBuilder('l')
            ->where('l.prix > :x')
            ->andWhere('l.nbPages < :y')
            ->setParameter('x', $x)
            ->setParameter('y', $y)
            ->orderBy('l.prix', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Question 5 : les 10 premiers, triés par prix décroissant
    public function findByPrixPages10Trie($x, $y)
    {
        return $this->createQueryBuilder('l')
            ->where('l.prix > :x')
            ->andWhere('l.nbPages < :y')
            ->setParameter('x', $x)
            ->setParameter('y', $y)
            ->orderBy('l.prix', 'DESC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();
    }

    // Question 7 : écrits par Fabien Potencier (jointure avec Auteur)
    public function findByPrixPagesAuteurTrie($x, $y)
    {
        return $this->createQueryBuilder('l')
            ->innerJoin('l.auteurs', 'a')
            ->where('l.prix > :x')
            ->andWhere('l.nbPages < :y')
            ->andWhere('a.prenom = :prenom')
            ->andWhere('a.nom = :nom')
            ->setParameter('x', $x)
            ->setParameter('y', $y)
            ->setParameter('prenom', 'Fabien')
            ->setParameter('nom', 'Potencier')
            ->orderBy('l.prix', 'DESC')
            ->getQuery()
            ->getResult();
    }
    /**
     * Recherche des livres. Tous les critères sont facultatifs.
     * (le formulaire de filtres sera ajouté à l'étape 3)
     *
     * @return Livre[]
     */
    public function rechercher(
        ?Categorie $categorie = null,
        ?Auteur $auteur = null,
        ?Editeur $editeur = null,
        ?string $motCle = null
    ): array {
        $qb = $this->createQueryBuilder('l')
            ->leftJoin('l.categorie', 'c')->addSelect('c')
            ->leftJoin('l.editeur', 'e')->addSelect('e')
            ->leftJoin('l.auteurs', 'a')->addSelect('a')
            ->orderBy('l.titre', 'ASC');

        if ($categorie) {
            $qb->andWhere('l.categorie = :categorie')->setParameter('categorie', $categorie);
        }
        if ($editeur) {
            $qb->andWhere('l.editeur = :editeur')->setParameter('editeur', $editeur);
        }
        if ($auteur) {
            $qb->andWhere(':auteur MEMBER OF l.auteurs')->setParameter('auteur', $auteur);
        }
        if ($motCle) {
            $qb->andWhere('l.titre LIKE :mot')->setParameter('mot', '%' . $motCle . '%');
        }

        return $qb->getQuery()->getResult();
    }
}