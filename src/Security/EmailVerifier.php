<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

class EmailVerifier
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Génère la signature de confirmation et envoie l'e-mail à l'utilisateur.
     */
    public function sendEmailConfirmation(string $verifyEmailRouteName, User $user, TemplatedEmail $email): void
    {
        // Génération des composants de la signature (URL signée, date d'expiration)
        $signatureComponents = $this->verifyEmailHelper->generateSignature(
            $verifyEmailRouteName,
            (string) $user->getId(),
            $user->getEmail(),
            ['id' => $user->getId()]
        );

        $context = $email->getContext();
        $context['signedUrl'] = $signatureComponents->getSignedUrl();
        $context['expiresAtMessageKey'] = $signatureComponents->getExpirationMessageKey();
        $context['expiresAtMessageData'] = $signatureComponents->getExpirationMessageData();

        $email->context($context);

        // Envoi effectif du mail
        $this->mailer->send($email);
    }

    /**
     * Valide la demande de confirmation et met à jour l'utilisateur.
     * * @throws VerifyEmailExceptionInterface
     */
    public function handleEmailConfirmation(Request $request, User $user): void
    {
        // Vérifie si le lien est valide (non expiré et signature correcte)
        $this->verifyEmailHelper->validateEmailConfirmationFromRequest(
            $request, 
            (string) $user->getId(), 
            $user->getEmail()
        );

        // Marque l'utilisateur comme actif/vérifié
        // Assurez-vous que la méthode setIsActive existe dans votre entité User
        $user->setIsActive(true);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }
}