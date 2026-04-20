<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\VisitorBadgeRepository;

#[ORM\Entity(repositoryClass: VisitorBadgeRepository::class)]
#[ORM\Table(name: 'visitor_badge')]
class VisitorBadge
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 45)]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 50)]
    private ?string $badgeCode = null;

    #[ORM\Column(length: 100)]
    private ?string $badgeName = null;

    #[ORM\Column(type: 'datetime')]  // ← AJOUTER type: 'datetime'
    private ?\DateTimeInterface $unlockedAt = null;

    public function __construct()
    {
        $this->unlockedAt = new \DateTime();
    }

    // Getters et Setters
    public function getId(): ?int { return $this->id; }
    
    public function getIpAddress(): ?string { return $this->ipAddress; }
    public function setIpAddress(string $ipAddress): self { $this->ipAddress = $ipAddress; return $this; }
    
    public function getBadgeCode(): ?string { return $this->badgeCode; }
    public function setBadgeCode(string $badgeCode): self { $this->badgeCode = $badgeCode; return $this; }
    
    public function getBadgeName(): ?string { return $this->badgeName; }
    public function setBadgeName(string $badgeName): self { $this->badgeName = $badgeName; return $this; }
    
    public function getUnlockedAt(): ?\DateTimeInterface { return $this->unlockedAt; }
    public function setUnlockedAt(\DateTimeInterface $unlockedAt): self { $this->unlockedAt = $unlockedAt; return $this; }
}