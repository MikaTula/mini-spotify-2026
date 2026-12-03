<?php

    declare(strict_types=1);

    namespace App\Mail;

    interface IMailer
    {
        public function send(string $to, string $subject, string $text): void;
    }
