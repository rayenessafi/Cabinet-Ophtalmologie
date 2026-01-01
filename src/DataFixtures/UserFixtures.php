<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Médecin (Super Admin)
        $medecin = new User();
        $medecin->setEmail('medecin@ophthalmologiste.com');
        $medecin->setNom('Med');
        $medecin->setPrenom('Fadhel');
        $medecin->setTelephone('72586952');
        $medecin->setDateNaissance(new \DateTime('1987-03-22'));
        $medecin->setAdresse('Tunis');
        $medecin->setRoles(['ROLE_SUPER_ADMIN']);
        $medecin->setIsActive(true);

        // Hash du mot de passe
        $medecin->setPassword(
            $this->passwordHasher->hashPassword($medecin, 'superadmin123')
        );

        $manager->persist($medecin);

        // Secrétaire (Admin)
        $secretaire = new User();
        $secretaire->setEmail('secretaire@ophthalmologiste.com');
        $secretaire->setNom('Mariem');
        $secretaire->setPrenom('Ben Brahem');
        $secretaire->setTelephone('0687654321');
        $secretaire->setDateNaissance(new \DateTime('1990-06-15'));
        $secretaire->setAdresse('Tunis');
        $secretaire->setRoles(['ROLE_ADMIN']);
        $secretaire->setIsActive(true);

        $secretaire->setPassword(
            $this->passwordHasher->hashPassword($secretaire, 'admin123')
        );

        $manager->persist($secretaire);

        $manager->flush();
    }
}
