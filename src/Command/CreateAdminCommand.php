<?php
// src/Command/CreateAdminCommand.php
namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Créer un utilisateur Admin (Secrétaire)',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Vérifier si un admin avec cet email existe déjà
        $existingAdmin = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => 'secretaire@ophthalmologiste.com']);

        if ($existingAdmin) {
            $io->warning('Un Admin avec cet email existe déjà : secretaire@ophthalmologiste.com');
            $io->note('Utilisez cet email pour vous connecter.');
            return Command::SUCCESS;
        }

        $user = new User();
        $user->setEmail('secretaire@ophthalmologiste.com');
        $user->setNom('Ben Brahem');
        $user->setPrenom('Mariem');
        $user->setTelephone('0687654321');
        $user->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
        $user->setIsActive(true);
        
        $hashedPassword = $this->passwordHasher->hashPassword($user, 'admin123');
        $user->setPassword($hashedPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Admin (Secrétaire) créé avec succès !');
        $io->table(
            ['Email', 'Mot de passe'],
            [['secretaire@ophthalmologiste.com', 'admin123']]
        );

        return Command::SUCCESS;
    }
}

