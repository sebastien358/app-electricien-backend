<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Services\MailerService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/user')]
class UserController extends AbstractController
{
    private UserPasswordHasherInterface $passwordHasher;
    private EntityManagerInterface $entityManager;
    private UserRepository $userRepository;
    private MailerService $mailerService;
    private LoggerInterface $logger;

    public function __construct(
        UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager,
        UserRepository $userRepository, MailerService $mailerService, LoggerInterface $logger
    ) {
        $this->passwordHasher = $passwordHasher;
        $this->entityManager = $entityManager;
        $this->userRepository = $userRepository;
        $this->mailerService = $mailerService;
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

    #[Route('/reset-forgot', methods: ['POST'])]
    public function resetForgot(Request $request): Response
    {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $email = $data['email'] ?? null;

            $user = $this->userRepository->findOneBy(['email' => $email]);
            if (!$user) {
                return $this->json(['type' => 'NO_EXISTING', 'message' => 'Cet utilisateur n\'existe pas'], Response::HTTP_CONFLICT);
            }

            $token = bin2hex(random_bytes(32));
            $dateTime = new \DateTimeImmutable('+30 minutes');

            $user->setResetToken($token);
            $user->setResetTokenExpiresAt($dateTime);

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $url = $this->getParameter('frontend_url') . '/reset-password?token=' . $token;

            $body = $this->render('emails/reset-password.html.twig', ['url' => $url])->getContent();
            $this->mailerService->sendEmail($email, 'Vous avez fait une demadne de réinitialisation', $body);

            return $this->json(['message' => 'Un email a été envoyé'], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            $this->logger->error('error de la vérification d\'un utilisateur', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/reset-password/{token}', methods: ['POST'])]
    public function resetPassword(string $token, Request $request): Response
    {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $password = $data['password'] ?? null;

            if (empty($password)) {
                return $this->json(['error' => 'Mot de passe manquant'], Response::HTTP_BAD_REQUEST);
            }

            if (empty($token)) {
                return $this->json(['error' => 'Token manquant'], Response::HTTP_BAD_REQUEST);
            }

            $user = $this->userRepository->findOneBy(['resetToken' => $token]);
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_NOT_FOUND);
            }

            $dateTime = new \DateTimeImmutable();

            if ($user->getResetTokenExpiresAt() < $dateTime) {
                $user->setResetToken(null);
                $user->setResetTokenExpiresAt(null);

                $this->entityManager->persist($user);
                $this->entityManager->flush();

                return $this->json(['type' => 'ERROR_RESET_PASSWORD', 'message' => 'Le lien a expiré'], Response::HTTP_CONFLICT);
            }

            $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);
            $user->setResetToken(null);
            $user->setResetTokenExpiresAt(null);

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            return $this->json(['message' => 'Le mot de passe a été modifié'], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            $this->logger->error('error de la modification du mot de passe', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
