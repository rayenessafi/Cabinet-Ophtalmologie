<?php

namespace App\Entity;

use App\Repository\ConsultationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConsultationRepository::class)]
class Consultation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $type = null;

     #[ORM\OneToOne(targetEntity: RendezVous::class)]
    #[ORM\JoinColumn(name: 'id_rendez_vous', nullable: false)]
    private ?RendezVous $rendezVous = null;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        
        if (!in_array($type, ['examen', 'diagnostic', 'suivie'])) {
            throw new \InvalidArgumentException("Le type doit être : examen, diagnostic ou suivie");
        }
        
        $this->type = $type;

        return $this;
    }
     public function getRendezVous(): ?RendezVous
    {
        return $this->rendezVous;
    }

    public function setRendezVous(?RendezVous $rendezVous): self
    {
        $this->rendezVous = $rendezVous;

        return $this;
    }
}