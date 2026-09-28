<?php

namespace App\Entity;

use App\Enum\HuntDifficulty;
use App\Repository\HuntRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HuntRepository::class)]
class Hunt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $huntLabel = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $huntDescription = null;

    #[ORM\Column(enumType: HuntDifficulty::class)]
    private HuntDifficulty $huntDifficulty;

    #[ORM\Column(nullable: true)]
    private ?int $huntDuration = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $huntDateStart = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $huntDateEnd = null;

    #[ORM\Column]
    private ?bool $huntAvailable = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $huntImage = null;

    #[ORM\ManyToOne(inversedBy: 'hunts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHuntLabel(): ?string
    {
        return $this->huntLabel;
    }

    public function setHuntLabel(string $huntLabel): static
    {
        $this->huntLabel = $huntLabel;

        return $this;
    }

    public function getHuntDescription(): ?string
    {
        return $this->huntDescription;
    }

    public function setHuntDescription(?string $huntDescription): static
    {
        $this->huntDescription = $huntDescription;

        return $this;
    }

    public function getHuntDifficulty(): HuntDifficulty
    {
        return $this->huntDifficulty;
    }

    public function setHuntDifficulty(HuntDifficulty $huntDifficulty): static
    {
        $this->huntDifficulty = $huntDifficulty;

        return $this;
    }

    public function getHuntDuration(): ?int
    {
        return $this->huntDuration;
    }

    public function setHuntDuration(?int $huntDuration): static
    {
        $this->huntDuration = $huntDuration;

        return $this;
    }

    public function getHuntDateStart(): ?\DateTimeImmutable
    {
        return $this->huntDateStart;
    }

    public function setHuntDateStart(\DateTimeImmutable $huntDateStart): static
    {
        $this->huntDateStart = $huntDateStart;

        return $this;
    }

    public function getHuntDateEnd(): ?\DateTimeImmutable
    {
        return $this->huntDateEnd;
    }

    public function setHuntDateEnd(\DateTimeImmutable $huntDateEnd): static
    {
        $this->huntDateEnd = $huntDateEnd;

        return $this;
    }

    public function isHuntAvailable(): ?bool
    {
        return $this->huntAvailable;
    }

    public function setHuntAvailable(bool $huntAvailable): static
    {
        $this->huntAvailable = $huntAvailable;

        return $this;
    }

    public function getHuntImage(): ?string
    {
        return $this->huntImage;
    }

    public function setHuntImage(?string $huntImage): static
    {
        $this->huntImage = $huntImage;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }
}
