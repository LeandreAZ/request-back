<?php

namespace App\Entity;

use App\Repository\BelongRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BelongRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_BELONG', columns: ['participant_id', 'team_id'])]
class Belong
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'belongs')]
    #[ORM\JoinColumn]
    private ?Team $team = null;

    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'belongs')]
    #[ORM\JoinColumn]
    private ?User $participant = null;

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }

    public function getParticipant(): ?User
    {
        return $this->participant;
    }

    public function setParticipant(?User $participant): static
    {
        $this->participant = $participant;

        return $this;
    }
}
