<?php

namespace App\Repository;

use App\Entity\Emprunt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    /**
     * Emprunts dont le livre n'a pas encore été rendu (dateRetour NULL).
     *
     * @return Emprunt[]
     */
    public function findEnCours(): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.dateRetour IS NULL')
            ->orderBy('e.dateEmprunt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Emprunts dont le livre a été rendu (dateRetour renseignée).
     *
     * @return Emprunt[]
     */
    public function findRetournes(): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.dateRetour IS NOT NULL')
            ->orderBy('e.dateRetour', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Emprunts en cours dont la date de retour prévue est dépassée.
     *
     * @return Emprunt[]
     */
    public function findEnRetard(): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.dateRetour IS NULL')
            ->andWhere('e.dateRetourPrevue < :maintenant')
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->orderBy('e.dateRetourPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countEnCours(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.dateRetour IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countRetournes(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.dateRetour IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countEnRetard(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.dateRetour IS NULL')
            ->andWhere('e.dateRetourPrevue < :maintenant')
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->getQuery()
            ->getSingleScalarResult();
    }
}
