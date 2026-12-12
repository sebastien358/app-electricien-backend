<?php

namespace App\Controller\Admin;

use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/admin')]
class ContactAdminController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private ContactRepository $contactRepository;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $entityManager, ContactRepository $contactRepository, LoggerInterface $logger
    ) {
        $this->entityManager = $entityManager;
        $this->contactRepository = $contactRepository;
        $this->logger = $logger;
    }

    #[Route('/contacts', methods: ['GET'])]
    public function index(#[MapQueryParameter] int $current, #[MapQueryParameter] int $limit, SerializerInterface $serializer): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_UNAUTHORIZED);
            }

            $contacts = $this->contactRepository->findAllContacts($current, $limit);
            $countContacts = $this->contactRepository->countContacts();

            $countNotSeen = $this->contactRepository->countNotSeen();

            $dataContacts = $serializer->normalize($contacts, 'json', ['groups' => ['contacts'], 'circular_reference_handler' => function ($object) {
                    return $object->getId();
                }
            ]);

            return $this->json([
                'contacts' => $dataContacts,
                'count' => (int) $countContacts,
                'pages' => (int) ceil($countContacts / $limit),
                'countNotSeen' => (int) $countNotSeen
            ], Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('Error de la récupérations des contacts : ', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/contacts/{id}/is-read', methods: ['PATCH'])]
    public function isRead(int $id): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_UNAUTHORIZED);
            }

            $contact = $this->contactRepository->find($id);
            if (!$contact) {
                return $this->json(['error' => 'Contact introuvable'], Response::HTTP_NOT_FOUND);
            }

            $contact->setIsRead(true);
            $this->entityManager->flush();

            return $this->json([
                'isRead' => $contact->getIsRead()
            ], Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('Erreur de la gestion de visibilité d\'un contact : ', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/contacts/{id}/delete', methods: ['DELETE'])]
    public function delete(int $id): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_UNAUTHORIZED);
            }

            $contact = $this->contactRepository->find($id);
            if (!$contact) {
                return $this->json(['error' => 'Contact introuvable'], Response::HTTP_NOT_FOUND);
            }

            $this->entityManager->remove($contact);
            $this->entityManager->flush();

            return $this->json(['message' => 'Le message a été supprimé'], Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('Erreur de la suppression d\'un contact : ', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
