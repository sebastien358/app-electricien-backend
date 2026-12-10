<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/user')]
class UserController extends AbstractController
{
    private UserRepository $userRepository;
    private LoggerInterface $logger;

    public function __construct(UserRepository $userRepository, LoggerInterface $logger)
    {
        $this->userRepository = $userRepository;
        $this->logger = $logger;
    }

    #[Route('/existing', methods: ['POST'])]
    public function existing(Request $request): Response
    {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $email = $data['email'] ?? null;

            $user = $this->userRepository->findOneBy(['email' => $email]);
            if (!$user) {
                return $this->json(['type' => 'NO_EXISTING', 'message' => 'Cet utilisateur n\'existe pas'], Response::HTTP_CONFLICT);
            }

            return $this->json(['success' => true], Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('error de la vérification d\'un utilisateur', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
