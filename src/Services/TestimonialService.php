<?php

namespace App\Services;

use App\Entity\Picture;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\SerializerInterface;

class TestimonialService
{
    private UploadFileService $uploadFileService;
    private EntityManagerInterface $entityManager;
    private SerializerInterface $serializer;

    public function __construct(
        UploadFileService $uploadFileService, EntityManagerInterface $entityManager, SerializerInterface $serializer
    ) {
        $this->uploadFileService = $uploadFileService;
        $this->entityManager = $entityManager;
        $this->serializer = $serializer;
    }

    public function testimonialDisplay($request, $testimonials)
    {
        $elems = ['groups' => ['testimonials', 'pictures'], 'circular_reference_handler' => function ($object) {
            return $object->getId();
        }];

        if (is_array($testimonials)) {
            $dataTestimonials = $this->serializer->normalize($testimonials, 'json', $elems);

            $urlFile = $request->getSchemeAndHttpHost() . '/images/';
            foreach ($dataTestimonials as &$testimonial) {
                foreach ($testimonial['pictures'] as &$picture) {
                    $picture['url'] = $urlFile .  $picture['url'];
                }
            }
            unset($testimonial);
            return $dataTestimonials;
        }

        return [];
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
