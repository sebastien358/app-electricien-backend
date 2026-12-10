<?php

namespace App\Entity;

use App\Repository\PictureRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PictureRepository::class)]
class Picture
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["pictures"])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Groups(["pictures"])]
    private ?string $url = null;

    #[ORM\ManyToOne(targetEntity: Testimonial::class, inversedBy: 'pictures', cascade: ['persist'])]
    #[Groups(["pictures"])]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Testimonial $testimonial = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): void
    {
        $this->url = $url;
    }

    public function getTestimonial(): ?Testimonial
    {
        return $this->testimonial;
    }

    public function setTestimonial(?Testimonial $testimonial): void
    {
        $this->testimonial = $testimonial;
    }
}
