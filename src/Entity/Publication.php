<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use App\Repository\PublicationRepository;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PublicationRepository::class)]
class Publication
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[ORM\Column(type: 'text')]
    private ?string $contenu = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $datePublication = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\OneToMany(mappedBy: 'publication', targetEntity: Commentaire::class, cascade: ['remove'])]
    private Collection $commentaires;

    #[ORM\OneToMany(mappedBy: 'publication', targetEntity: Like::class, cascade: ['remove'])]
    private Collection $likes;

    // ===== AJOUT POUR LES RÉACTIONS (non persisté) =====
    private array $reactionsCounts = [];

    public function __construct()
    {
        $this->commentaires = new ArrayCollection();
        $this->likes = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getTitre(): ?string { return $this->titre; }
    public function getContenu(): ?string { return $this->contenu; }
    public function getDatePublication(): ?\DateTimeInterface { return $this->datePublication; }
    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getCommentaires(): Collection { return $this->commentaires; }

    // Setters
    public function setTitre(string $titre): self { $this->titre = $titre; return $this; }
    public function setContenu(string $contenu): self { $this->contenu = $contenu; return $this; }
    public function setDatePublication(?\DateTimeInterface $datePublication): self { $this->datePublication = $datePublication; return $this; }
    public function setImageUrl(?string $imageUrl): self { $this->imageUrl = $imageUrl; return $this; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function addCommentaire(Commentaire $commentaire): static
    {
        if (!$this->commentaires->contains($commentaire)) {
            $this->commentaires->add($commentaire);
            $commentaire->setPublication($this);
        }
        return $this;
    }

    public function removeCommentaire(Commentaire $commentaire): static
    {
        if ($this->commentaires->removeElement($commentaire)) {
            if ($commentaire->getPublication() === $this) {
                $commentaire->setPublication(null);
            }
        }
        return $this;
    }

    // ===== GETTERS POUR LES LIKES =====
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