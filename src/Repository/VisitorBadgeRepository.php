<?php

namespace App\Repository;

use App\Entity\VisitorBadge;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<VisitorBadge>
 */
class VisitorBadgeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, VisitorBadge::class);
    }

    public function findByIp(string $ipAddress): array
    {
        return $this->findBy(['ipAddress' => $ipAddress]);
    }
}