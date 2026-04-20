<?php

namespace App\Repository;

use App\Entity\VisitorStats;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<VisitorStats>
 */
class VisitorStatsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, VisitorStats::class);
    }

    public function findByIp(string $ipAddress): ?VisitorStats
    {
        return $this->findOneBy(['ipAddress' => $ipAddress]);
    }
}