<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\BannedIpRepository;

#[ORM\Entity(repositoryClass: BannedIpRepository::class)]
#[ORM\Table(name: 'banned_ip')]
class BannedIp
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 45)]
    private ?string $ipAddress = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $bannedAt = null;

    #[ORM\Column]
    private ?int $warningCount = 0;

    public function __construct()
    {
        $this->bannedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    
    public function getIpAddress(): ?string { return $this->ipAddress; }
    public function setIpAddress(string $ipAddress): self { $this->ipAddress = $ipAddress; return $this; }
    
    public function getBannedAt(): ?\DateTimeImmutable { return $this->bannedAt; }
    
    public function getWarningCount(): ?int { return $this->warningCount; }
    public function setWarningCount(int $warningCount): self { $this->warningCount = $warningCount; return $this; }
    
    public function incrementWarningCount(): self 
    { 
        $this->warningCount++; 
        return $this; 
    }
    
    public function isBanned(): bool 
    { 
        return $this->warningCount >= 3; 
    }
}