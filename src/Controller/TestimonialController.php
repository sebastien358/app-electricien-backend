<?php

namespace App\Controller;

use App\Entity\Testimonial;
use App\Form\TestimonialType;
use App\Services\TestimonialService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class TestimonialController extends AbstractController
{
    private LoggerInterface $logger;
    private TestimonialService $testimonialService;
    private EntityManagerInterface $entityManager;

    public function __construct(
        LoggerInterface $logger, testimonialService $testimonialService, EntityManagerInterface $entityManager
    ) {
        $this->logger = $logger;
        $this->testimonialService = $testimonialService;
        $this->entityManager = $entityManager;
    }

    #[Route('/testimonials/add', methods: ['POST'])]
    public function new(Request $request): Response
    {
        try {
            $testimonial = new Testimonial();

            $form = $this->createForm(TestimonialType::class, $testimonial);
            $data = $request->request->all();
            $form->submit($data);

            if (!$form->isSubmitted() || !$form->isValid()) {
                $errors = $this->getErrorMessages($form);
                return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
            }

            $image = $request->files->get('picture') ?? null;
            $this->testimonialService->testimonialPicture($testimonial, $image);

            $this->entityManager->persist($testimonial);
            $this->entityManager->flush();

            return $this->json(['message', 'Le témoignage a bie été ajouté'], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            $this->logger->error('error de l\'ajout d\'un témoignage', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function getErrorMessages(FormInterface $form): array
    {
        $errors = [];
        foreach ($form->getErrors() as $key => $error) {
            $errors[] = $error->getMessage();
        }
        foreach ($form->all() as $child) {
            if ($child->isSubmitted() && !$child->isValid()) {
                $errors[$child->getName()] = $this->getErrorMessages($child);
            }
        }
        return $errors;
    }
}
