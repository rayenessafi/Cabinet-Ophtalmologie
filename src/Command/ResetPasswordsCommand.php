<?php
// src/Command/ResetPasswordsCommand.php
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
    name: 'app:reset-passwords',
    description: 'Réinitialiser les mots de passe des comptes par défaut',
)]
class ResetPasswordsCommand extends Command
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

        $io->title('Réinitialisation des mots de passe');

        // Réinitialiser le mot de passe du Super Admin
        $superAdmin = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'medecin@ophthalmologiste.com']);

        if ($superAdmin) {
            $hashedPassword = $this->passwordHasher->hashPassword($superAdmin, 'superadmin123');
            $superAdmin->setPassword($hashedPassword);
            $superAdmin->setRoles(['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ROLE_USER']);
            $superAdmin->setIsActive(true);
            $this->entityManager->flush();
            $io->success('Mot de passe Super Admin réinitialisé : superadmin123');
        } else {
            $io->warning('Super Admin non trouvé');
        }

        // Réinitialiser le mot de passe de l'Admin
        $admin = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'secretaire@ophthalmologiste.com']);

        if ($admin) {
            $hashedPassword = $this->passwordHasher->hashPassword($admin, 'admin123');
            $admin->setPassword($hashedPassword);
            $admin->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
            $admin->setIsActive(true);
            $this->entityManager->flush();
            $io->success('Mot de passe Admin réinitialisé : admin123');
        } else {
            $io->warning('Admin non trouvé');
        }

        $io->table(
            ['Email', 'Mot de passe', 'Rôle'],
            [
                ['medecin@ophthalmologiste.com', 'superadmin123', 'Super Admin'],
                ['secretaire@ophthalmologiste.com', 'admin123', 'Admin'],
            ]
        );

        return Command::SUCCESS;
    }
}

