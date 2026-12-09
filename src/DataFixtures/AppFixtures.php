<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $user = new User();

        $password = $this->passwordHasher->hashPassword($user, 'aaaaaaaa');
        $user->setPassword($password);
        $user->setRoles(['ROLE_ADMIN']);
        $user->setEmail('sebastienpetit27330@gmail.com');
        $manager->persist($user);

        $manager->flush();
    }
}
