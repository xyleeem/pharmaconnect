<?php

namespace App\Repository;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LigneCommande>
 */
class LigneCommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LigneCommande::class);
    }

    /**
     * Calculate the total amount of an order from its order lines.
     */
    public function calculateOrderTotal(Commande $commande): float
    {
        $result = $this->createQueryBuilder('l')
            ->select('SUM(l.quantite * l.prixUnitaire)')
            ->where('l.commande = :commande')
            ->setParameter('commande', $commande)
            ->getQuery()
            ->getSingleScalarResult();

        return round((float) ($result ?? 0), 2);
    }
}