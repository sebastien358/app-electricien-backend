<?php

namespace App\Entity;

use App\Repository\TestimonialRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TestimonialRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Testimonial
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["testimonials"])]
    private ?int $id = null;

    #[ORM\Column(type: 'integer')]
    #[Groups(["testimonials"])]
    private ?int $rating = null;

    #[ORM\Column(type: 'string', length: 50)]
    #[Groups(["testimonials"])]
    private ?string $name = null;

    #[ORM\Column(type: 'string', length: 40)]
    #[Groups(["testimonials"])]
    private ?string $workType = null;

    #[ORM\Column(type: 'string', length: 220)]
    #[Groups(["testimonials"])]
    private ?string $testimonial = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(["testimonials"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(["testimonials"])]
    private bool $isRead = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(["testimonials"])]
    private ?bool $isPublished = false;

    #[ORM\OneToMany(targetEntity: Picture::class, mappedBy: 'testimonial', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(["testimonials"])]
    private Collection $pictures;

    public function __construct()
    {
        $this->pictures = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function prePersist()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(?int $rating): void
    {
        $this->rating = $rating;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getWorkType(): ?string
    {
        return $this->workType;
    }

    public function setWorkType(?string $workType): void
    {
        $this->workType = $workType;
    }

    public function getTestimonial(): ?string
    {
        return $this->testimonial;
    }

    public function setTestimonial(?string $testimonial): void
    {
        $this->testimonial = $testimonial;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getIsRead(): ?bool
    {
        return $this->isRead;
    }

    public function setIsRead(?bool $isRead): void
    {
        $this->isRead = $isRead;
    }

    public function getIsPublished(): ?bool
    {
        return $this->isPublished;
    }

    public function setIsPublished(?bool $isPublished): void
    {
        $this->isPublished = $isPublished;
    }

    public function getPictures(): Collection
    {
        return $this->pictures;
    }

    public function addPicture(Picture $picture): void
    {
        if (!$this->pictures->contains($picture)) {
            $this->pictures->add($picture);
            $picture->setTestimonial($this);
        }
    }

    public function removePicture(Picture $picture): void
    {
        if ($this->pictures->removeElement($picture)) {
            if ($picture->getTestimonial() === $this) {
                $picture->setTestimonial(null);
            }
        }
    }
}
