<?php

namespace App\Entity;

use App\Repository\FichierRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FichierRepository::class)]
class Fichier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nomFichier = null;

    // Ajout du ? devant \DateTimeImmutable
    #[ORM\Column(nullable: false)]
    private ?\DateTimeImmutable $dateCreation = null;

    // Ajout du ? devant string
    #[ORM\Column(type: Types::TEXT, nullable: false)]
    private ?string $cle_chiffree = null;

    // Ajout du ? devant string
    #[ORM\Column(type: Types::BIGINT, nullable: false)]
    private ?string $taille = null;

    #[ORM\Column(length: 255, unique: true, nullable: false)]
    private ?string $chemin_serveur = null;

    // Ajout de JoinColumn pour interdire un fichier orphelin en base
    #[ORM\ManyToOne(inversedBy: 'fichiers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $idUtilisateur = null;

    /**
     * @var Collection<int, Partage>
     */
    #[ORM\OneToMany(targetEntity: Partage::class, mappedBy: 'fichier')]
    private Collection $partages;

    public function __construct()
    {
        $this->partages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomFichier(): ?string
    {
        return $this->nomFichier;
    }

    public function setNomFichier(string $nomFichier): static
    {
        $this->nomFichier = $nomFichier;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    public function getCleChiffree(): ?string
    {
        return $this->cle_chiffree;
    }

    public function setCleChiffree(string $cle_chiffree): static
    {
        $this->cle_chiffree = $cle_chiffree;

        return $this;
    }

    public function getTaille(): ?string
    {
        return $this->taille;
    }

    public function setTaille(string $taille): static
    {
        $this->taille = $taille;

        return $this;
    }

    public function getIdUtilisateur(): ?Utilisateur
    {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(?Utilisateur $idUtilisateur): static
    {
        $this->idUtilisateur = $idUtilisateur;

        return $this;
    }

    /**
     * @return Collection<int, Partage>
     */
    public function getPartages(): Collection
    {
        return $this->partages;
    }

    public function addPartage(Partage $partage): static
    {
        if (!$this->partages->contains($partage)) {
            $this->partages->add($partage);
            $partage->setFichier($this);
        }

        return $this;
    }

    public function removePartage(Partage $partage): static
    {
        if ($this->partages->removeElement($partage)) {
            if ($partage->getFichier() === $this) {
                $partage->setFichier(null);
            }
        }

        return $this;
    }

    public function getCheminServeur(): ?string
    {
        return $this->chemin_serveur;
    }

    public function setCheminServeur(string $chemin_serveur): static
    {
        $this->chemin_serveur = $chemin_serveur;

        return $this;
    }
}