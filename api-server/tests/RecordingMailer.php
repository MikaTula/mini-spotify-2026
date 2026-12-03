<?php

    use App\Mail\IMailer;

    class RecordingMailer implements IMailer
    {
        /** @var list<array{to: string, subject: string, text: string}> */
        public array $messages = [];

        public function send(string $to, string $subject, string $text): void
        {
            $this->messages[] = ['to' => $to, 'subject' => $subject, 'text' => $text];
        }
    }
