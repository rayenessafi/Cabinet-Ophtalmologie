<?php
// src/Command/CreateSuperAdminCommand.php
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
    name: 'app:create-super-admin',
    description: 'Créer un utilisateur Super Admin',
)]
class CreateSuperAdminCommand extends Command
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

        // Vérifier si un super admin existe déjà
        $existingSuperAdmin = $this->entityManager
            ->getRepository(User::class)
            ->createQueryBuilder('u')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_SUPER_ADMIN%')
            ->getQuery()
            ->getOneOrNullResult();

        if ($existingSuperAdmin) {
            $io->warning('Un Super Admin existe déjà : ' . $existingSuperAdmin->getEmail());
            $io->note('Utilisez cet email pour vous connecter.');
            return Command::SUCCESS;
        }

        $user = new User();
        $user->setEmail('medecin@ophthalmologiste.com');
        $user->setNom('Admin');
        $user->setPrenom('Super');
        $user->setTelephone('0123456789');
        $user->setRoles(['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ROLE_USER']);
        $user->setIsActive(true);
        
        $hashedPassword = $this->passwordHasher->hashPassword($user, 'superadmin123');
        $user->setPassword($hashedPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Super Admin créé avec succès !');
        $io->table(
            ['Email', 'Mot de passe'],
            [['medecin@ophthalmologiste.com', 'superadmin123']]
        );

        return Command::SUCCESS;
    }
}