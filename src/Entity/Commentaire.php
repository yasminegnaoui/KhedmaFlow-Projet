<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use App\Repository\CommentaireRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommentaireRepository::class)]
class Commentaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'text')]
    private ?string $contenu = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $dateCommentaire = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'commentaires')]
    #[ORM\JoinColumn(name: 'publicationId', referencedColumnName: 'id')]
    private ?Publication $publication = null;

    // ===== AJOUT POUR LE SYSTÈME DE LIKES =====
    #[ORM\OneToMany(mappedBy: 'commentaire', targetEntity: Like::class, cascade: ['remove'])]
    private Collection $likes;

    // ===== AJOUT POUR LES RÉACTIONS (non persisté) =====
    private array $reactionsCounts = [];

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->likes = new ArrayCollection();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getContenu(): ?string { return $this->contenu; }
    public function getDateCommentaire(): ?\DateTimeInterface { return $this->dateCommentaire; }
    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getPublication(): ?Publication { return $this->publication; }

    // Setters
    public function setContenu(string $contenu): self { $this->contenu = $contenu; return $this; }
    public function setDateCommentaire(?\DateTimeInterface $dateCommentaire): self { $this->dateCommentaire = $dateCommentaire; return $this; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }
    public function setPublication(?Publication $publication): self { $this->publication = $publication; return $this; }

    // ===== GETTERS POUR LES LIKES (SANS USER) =====
    public function getLikes(): Collection
    {
        return $this->likes;
    }

    public function getLikesCount(): int
    {
        return $this->likes->count();
    }

    // ===== GETTERS ET SETTERS POUR LES RÉACTIONS =====
    public function getReactionsCounts(): array
    {
        return $this->reactionsCounts;
    }

    public function setReactionsCounts(array $counts): self
    {
        $this->reactionsCounts = $counts;
        return $this;
    }
}