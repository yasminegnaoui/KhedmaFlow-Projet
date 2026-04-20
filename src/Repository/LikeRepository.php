<?php

namespace App\Repository;

use App\Entity\Like;
use App\Entity\Publication;
use App\Entity\Commentaire;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Like>
 */
class LikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Like::class);
    }

    public function isLikedByIp(string $ipAddress, $entity): bool
    {
        $criteria = ['ipAddress' => $ipAddress];
        
        if ($entity instanceof Publication) {
            $criteria['publication'] = $entity;
        } elseif ($entity instanceof Commentaire) {
            $criteria['commentaire'] = $entity;
        } else {
            return false;
        }
        
        return $this->findOneBy($criteria) !== null;
    }

    public function addLike(string $ipAddress, $entity): void
    {
        $like = new Like();
        $like->setIpAddress($ipAddress);
        
        if ($entity instanceof Publication) {
            $like->setPublication($entity);
        } elseif ($entity instanceof Commentaire) {
            $like->setCommentaire($entity);
        }
        
        $this->getEntityManager()->persist($like);
        $this->getEntityManager()->flush();
    }

    public function removeLike(string $ipAddress, $entity): void
    {
        $criteria = ['ipAddress' => $ipAddress];
        
        if ($entity instanceof Publication) {
            $criteria['publication'] = $entity;
        } elseif ($entity instanceof Commentaire) {
            $criteria['commentaire'] = $entity;
        } else {
            return;
        }
        
        $like = $this->findOneBy($criteria);
        
        if ($like) {
            $this->getEntityManager()->remove($like);
            $this->getEntityManager()->flush();
        }
    }

    public function countLikes($entity): int
    {
        $criteria = [];
        
        if ($entity instanceof Publication) {
            $criteria['publication'] = $entity;
        } elseif ($entity instanceof Commentaire) {
            $criteria['commentaire'] = $entity;
        } else {
            return 0;
        }
        
        return $this->count($criteria);
    }
}