<?php

    declare(strict_types=1);

    namespace App\Mail;

    class ActivationMail
    {
        public function __construct(
            private readonly IMailer $mailer,
            private readonly string $publicBaseUrl = 'http://hello-docker.loc',
        ) {}

        public function send(string $email, string $token): void
        {
            $link = rtrim($this->publicBaseUrl, '/') . '/api/auth/activate?token=' . $token;
            $this->mailer->send($email, 'Confirm your email', "Confirm your email:\n" . $link);
        }
    }
