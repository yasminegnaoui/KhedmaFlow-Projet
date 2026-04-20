<?php

namespace App\Repository;

use App\Entity\Reaction;
use App\Entity\Publication;
use App\Entity\Commentaire;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reaction::class);
    }

    public function getReactionsCount($entity): array
    {
        $criteria = [];
        
        if ($entity instanceof Publication) {
            $criteria['publication'] = $entity;
        } elseif ($entity instanceof Commentaire) {
            $criteria['commentaire'] = $entity;
        } else {
            return [];
        }
        
        $results = $this->createQueryBuilder('r')
            ->select('r.type, COUNT(r.id) as count')
            ->where('r.publication = :entity OR r.commentaire = :entity')
            ->setParameter('entity', $entity)
            ->groupBy('r.type')
            ->getQuery()
            ->getResult();
        
        $counts = [];
        foreach ($results as $result) {
            $counts[$result['type']] = $result['count'];
        }
        
        return $counts;
    }

    public function getUserReaction(string $ipAddress, $entity): ?string
    {
        $criteria = ['ipAddress' => $ipAddress];
        
        if ($entity instanceof Publication) {
            $criteria['publication'] = $entity;
        } elseif ($entity instanceof Commentaire) {
            $criteria['commentaire'] = $entity;
        } else {
            return null;
        }
        
        $reaction = $this->findOneBy($criteria);
        return $reaction ? $reaction->getType() : null;
    }

    public function setReaction(string $ipAddress, $entity, string $type): void
    {
        $criteria = ['ipAddress' => $ipAddress];
        
        if ($entity instanceof Publication) {
            $criteria['publication'] = $entity;
        } elseif ($entity instanceof Commentaire) {
            $criteria['commentaire'] = $entity;
        } else {
            return;
        }
        
        $existing = $this->findOneBy($criteria);
        
        if ($existing) {
            if ($existing->getType() === $type) {
                $this->getEntityManager()->remove($existing);
            } else {
                $existing->setType($type);
            }
        } else {
            $reaction = new Reaction();
            $reaction->setIpAddress($ipAddress);
            $reaction->setType($type);
            
            if ($entity instanceof Publication) {
                $reaction->setPublication($entity);
            } else {
                $reaction->setCommentaire($entity);
            }
            
            $this->getEntityManager()->persist($reaction);
        }
        
        $this->getEntityManager()->flush();
    }
}