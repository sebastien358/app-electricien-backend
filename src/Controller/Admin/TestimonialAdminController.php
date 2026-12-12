<?php

namespace App\Controller\Admin;

use App\Repository\TestimonialRepository;
use App\Services\TestimonialService;
use App\Services\UploadFileService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
class TestimonialAdminController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private TestimonialRepository $testimonialRepository;
    private TestimonialService $testimonialService;
    private UploadFileService $uploadFileService;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $entityManager, TestimonialRepository $testimonialRepository,
        TestimonialService $testimonialService, UploadFileService $uploadFileService, LoggerInterface $logger
    ) {
        $this->entityManager = $entityManager;
        $this->testimonialRepository = $testimonialRepository;
        $this->testimonialService = $testimonialService;
        $this->uploadFileService = $uploadFileService;
        $this->logger = $logger;
    }

    #[Route('/testimonials', methods: ['GET'])]
    public function index(#[MapQueryParameter] int $current, #[MapQueryParameter] int $limit, Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }
            $testimonials = $this->testimonialRepository->findAllTestimonialsAdmin($current, $limit);
            $dataTestimonials = $this->testimonialService->testimonialDisplay($request, $testimonials);

            $countTestimonials = $this->testimonialRepository->countAdminTestimonials();
            $countNotSeen = $this->testimonialRepository->countTestimonialNotSeen();

            return $this->json([
                'testimonials' => $dataTestimonials,
                'countTestimonials' => (int) $countTestimonials,
                'countNotSeen' => (int) $countNotSeen,
                'pages' => (int) ceil($countTestimonials / $limit)
            ], Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('Error de la récupération des témoignages', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/testimonials/{id}/is-read', methods: ['PATCH'])]
    public function isRead(int $id): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }

            $testimonial = $this->testimonialRepository->find($id);
            if (!$testimonial) {
                return $this->json(['error' => 'Testimonial not found'], Response::HTTP_NOT_FOUND);
            }

            $testimonial->setIsRead(true);
            $this->entityManager->flush();

            return $this->json([
                'isRead' => $testimonial->getIsRead()
            ], Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('`Erreur de la gestion d\'affichage d\'un témoignage', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/testimonials/{id}/toggle', methods: ['PATCH'])]
    public function toggle(int $id): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }

            $testimonial = $this->testimonialRepository->find($id);
            if (!$testimonial) {
                return $this->json(['error' => 'Testimonial not found'], Response::HTTP_NOT_FOUND);
            }

            $testimonial->setIsPublished(!$testimonial->getIsPublished());
            $this->entityManager->flush();

            return $this->json([
                'isPublished' => $testimonial->getIsPublished()
            ], Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('`Erreur de la gestion d\'affichage d\'un témoignage', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/testimonials/{id}/delete', methods: ['DELETE'])]
    public function delete(int $id): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }

            $testimonial = $this->testimonialRepository->find($id);
            if (!$testimonial) {
                return $this->json(['error' => 'Testimonial not found'], Response::HTTP_NOT_FOUND);
            }

            $image = $testimonial->getPictures()->first();
            $this->uploadFileService->removeImage($image);

            $this->entityManager->remove($testimonial);
            $this->entityManager->flush();

            return $this->json(['message' => 'Le Témoignage a été supprimé'], Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('`Erreur de la gestion d\'affichage d\'un témoignage', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
