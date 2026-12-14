<?php

namespace App\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/admin')]
class UserAdminController extends AbstractController
{
    private LoggerInterface $logger;
    private EntityManagerInterface $entityManager;
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(
        EntityManagerInterface $entityManager, LoggerInterface $logger, UserPasswordHasherInterface $passwordHasher
    ) {
        $this->entityManager = $entityManager;
        $this->logger = $logger;
        $this->passwordHasher = $passwordHasher;
    }

    #[Route('/me')]
    public function account(SerializerInterface $serializer): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_UNAUTHORIZED);
            }

            $dataUser = $serializer->normalize($user, 'json', ['groups' => ['user'],
                    'circular_reference_handler' => function ($object) {
                        return $object->getId();
                }
            ]);

            return $this->json($dataUser, Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('error la récupération des données de l\'utilisateur connecté : ', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/update-account', methods: ['POST'])]
    public function updateAccount(Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_UNAUTHORIZED);
            }

            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $password = $data['password'] ?? null;

            if (!$password) {
                return $this->json(['error' => 'Le mot de passe est manquant'], Response::HTTP_BAD_REQUEST);
            }

            if (
                strlen($password) < 12
                || !preg_match('/[A-Z]/', $password)
                || !preg_match('/[0-9]/', $password)
                || !preg_match('/[^A-Za-z0-9]/', $password)
            ) {
                return $this->json(['error' => '12 caractères minimum, 1 majuscule, 1 chiffre et 1 caractère spécial'], Response::HTTP_BAD_REQUEST);
            }

            $user->setPassword($this->passwordHasher->hashPassword($user, $password));
            $this->entityManager->flush();

            return $this->json(['message' => 'Le mot de passe a été modifié'], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            $this->logger->error('error de la modification du mot de passe : ', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
