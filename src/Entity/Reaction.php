<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ReactionRepository;

#[ORM\Entity(repositoryClass: ReactionRepository::class)]
#[ORM\Table(name: 'reaction')]
class Reaction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 45)]
    private ?string $ipAddress = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'publication_id', nullable: true)]
    private ?Publication $publication = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'commentaire_id', nullable: true)]
    private ?Commentaire $commentaire = null;

    #[ORM\Column(length: 50)]
    private ?string $type = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    
    public function getIpAddress(): ?string { return $this->ipAddress; }
    public function setIpAddress(string $ipAddress): self { $this->ipAddress = $ipAddress; return $this; }
    
    public function getPublication(): ?Publication { return $this->publication; }
    public function setPublication(?Publication $publication): self { $this->publication = $publication; return $this; }
    
    public function getCommentaire(): ?Commentaire { return $this->commentaire; }
    public function setCommentaire(?Commentaire $commentaire): self { $this->commentaire = $commentaire; return $this; }
    
    public function getType(): ?string { return $this->type; }
    public function setType(string $type): self { $this->type = $type; return $this; }
    
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }
}