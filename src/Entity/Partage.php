<?php

namespace App\Entity;

use App\Repository\PartageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PartageRepository::class)]
class Partage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: false)]
    private ?\DateTimeImmutable $datePartage = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    private ?string $cle_partage_chiffree = null;

    #[ORM\ManyToOne(inversedBy: 'partages')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Fichier $fichier = null;

    #[ORM\ManyToOne(inversedBy: 'partagesRecus')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $destinataire = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDatePartage(): ?\DateTimeImmutable
    {
        return $this->datePartage;
    }

    public function setDatePartage(\DateTimeImmutable $datePartage): static
    {
        $this->datePartage = $datePartage;

        return $this;
    }

    public function getClePartageChiffree(): ?string
    {
        return $this->cle_partage_chiffree;
    }

    public function setClePartageChiffree(string $cle_partage_chiffree): static
    {
        $this->cle_partage_chiffree = $cle_partage_chiffree;

        return $this;
    }

    public function getFichier(): ?Fichier
    {
        return $this->fichier;
    }

    public function setFichier(?Fichier $fichier): static
    {
        $this->fichier = $fichier;

        return $this;
    }

    public function getDestinataire(): ?Utilisateur
    {
        return $this->destinataire;
    }

    public function setDestinataire(?Utilisateur $destinataire): static
    {
        $this->destinataire = $destinataire;

        return $this;
    }
}