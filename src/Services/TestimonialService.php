<?php

namespace App\Services;

use App\Entity\Picture;
use Doctrine\ORM\EntityManagerInterface;

class TestimonialService
{
    private UploadFileService $uploadFileService;
    private EntityManagerInterface $entityManager;

    public function __construct(
        UploadFileService $uploadFileService, EntityManagerInterface $entityManager
    ) {
        $this->uploadFileService = $uploadFileService;
        $this->entityManager = $entityManager;
    }

    public function testimonialPicture($testimonial, $image)
    {
        if (!$image) return null;

        if ($image->getSize() > 2 * 1024 * 1024) {
            throw new \Error('Image trop lourde (2 Mo max)');
        }

        $newFile = $this->uploadFileService->upload($image);

        $picture = new Picture();
        $picture->setUrl($newFile);
        $picture->setTestimonial($testimonial);
        $testimonial->addPicture($picture);
        $this->entityManager->persist($picture);
        $this->entityManager->flush();
    }
}
