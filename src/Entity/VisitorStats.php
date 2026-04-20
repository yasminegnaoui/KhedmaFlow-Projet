<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\VisitorStatsRepository;

#[ORM\Entity(repositoryClass: VisitorStatsRepository::class)]
#[ORM\Table(name: 'visitor_stats')]
class VisitorStats
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 45, unique: true)]
    private ?string $ipAddress = null;

    #[ORM\Column]
    private ?int $xp = 0;

    #[ORM\Column]
    private ?int $level = 1;

    #[ORM\Column]
    private ?int $publicationsCount = 0;

    #[ORM\Column]
    private ?int $commentsCount = 0;

    #[ORM\Column]
    private ?int $likesGiven = 0;

    #[ORM\Column]
    private ?int $likesReceived = 0;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $lastActivity = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $firstActivity = null;

    // ===== AJOUT : EMAIL =====
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $email = null;
    // ===== FIN AJOUT =====

    public function __construct()
    {
        $this->firstActivity = new \DateTime();
        $this->lastActivity = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    
    public function getIpAddress(): ?string { return $this->ipAddress; }
    public function setIpAddress(string $ipAddress): self { $this->ipAddress = $ipAddress; return $this; }
    
    public function getXp(): ?int { return $this->xp; }
    public function setXp(int $xp): self { $this->xp = $xp; return $this; }
    public function addXp(int $xp): self { $this->xp += $xp; return $this; }
    
    public function getLevel(): ?int { return $this->level; }
    public function setLevel(int $level): self { $this->level = $level; return $this; }
    
    public function getPublicationsCount(): ?int { return $this->publicationsCount; }
    public function setPublicationsCount(int $count): self { $this->publicationsCount = $count; return $this; }
    public function incrementPublicationsCount(): self { $this->publicationsCount++; return $this; }
    
    public function getCommentsCount(): ?int { return $this->commentsCount; }
    public function setCommentsCount(int $count): self { $this->commentsCount = $count; return $this; }
    public function incrementCommentsCount(): self { $this->commentsCount++; return $this; }
    
    public function getLikesGiven(): ?int { return $this->likesGiven; }
    public function setLikesGiven(int $count): self { $this->likesGiven = $count; return $this; }
    public function incrementLikesGiven(): self { $this->likesGiven++; return $this; }
    
    public function getLikesReceived(): ?int { return $this->likesReceived; }
    public function setLikesReceived(int $count): self { $this->likesReceived = $count; return $this; }
    public function incrementLikesReceived(): self { $this->likesReceived++; return $this; }
    
    public function getLastActivity(): ?\DateTimeInterface { return $this->lastActivity; }
    public function setLastActivity(\DateTimeInterface $lastActivity): self { $this->lastActivity = $lastActivity; return $this; }
    
    public function getFirstActivity(): ?\DateTimeInterface { return $this->firstActivity; }
    public function setFirstActivity(\DateTimeInterface $firstActivity): self { $this->firstActivity = $firstActivity; return $this; }

    // ===== AJOUT : GETTER ET SETTER POUR EMAIL =====
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): self { $this->email = $email; return $this; }
    // ===== FIN AJOUT =====
    
    public function recalculateLevel(): self
    {
        $levels = [0 => 1, 100 => 2, 350 => 3, 800 => 4, 1500 => 5, 2500 => 6, 4000 => 7, 6000 => 8, 8500 => 9, 12000 => 10];
        $level = 1;
        foreach ($levels as $xpNeeded => $lvl) {
            if ($this->xp >= $xpNeeded) $level = $lvl;
        }
        $this->level = $level;
        return $this;
    }
}