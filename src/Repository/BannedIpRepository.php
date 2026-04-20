<?php

namespace App\Repository;

use App\Entity\BannedIp;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BannedIp>
 */
class BannedIpRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BannedIp::class);
    }

    public function findOneByIp(string $ipAddress): ?BannedIp
    {
        return $this->findOneBy(['ipAddress' => $ipAddress]);
    }
}