<?php

namespace App\Service;

use App\Entity\Courier;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * Notifie le livreur lors de la création de son compte.
 *
 * Envoie un e-mail via Symfony Mailer (SMTP).
 * Configurer MAILER_DSN dans .env.local :
 *   MAILER_DSN=smtp://user:password@smtp.example.com:587
 *
 * En cas d'échec d'envoi, l'erreur est loguée sans bloquer la création.
 */
class CourierNotificationService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {}

    public function notifyCreation(Courier $courier, string $plainPassword): void
    {
        $body = sprintf(
            "Bonjour %s %s,\n\nVotre compte livreur CityLunch a été créé.\n\nE-mail : %s\nMot de passe : %s\n\nVeuillez changer votre mot de passe dès votre première connexion.\n\nL'équipe CityLunch",
            $courier->getFirstName(),
            $courier->getLastName(),
            $courier->getEmail(),
            $plainPassword
        );

        $email = (new Email())
            ->from('hello@demomailtrap.co')
            ->to($courier->getEmail())
            ->subject('Bienvenue sur CityLunch — vos identifiants')
            ->text($body);

        try {
            $this->mailer->send($email);
            $this->logger->info('[CityLunch] E-mail de bienvenue envoyé', ['to' => $courier->getEmail()]);
        } catch (\Throwable $e) {
            $this->logger->error('[CityLunch] Échec envoi e-mail livreur', [
                'to'    => $courier->getEmail(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
