<?php

    declare(strict_types=1);

    namespace App\Mail;

    use RuntimeException;

    class SmtpMailer implements IMailer
    {
        public function __construct(
            private readonly string $host = 'cm-mailpit:1025',
            private readonly string $from = 'noreply@hello-docker.loc',
        ) {}

        public function send(string $to, string $subject, string $text): void
        {
            $socket = stream_socket_client('tcp://' . $this->host, $errno, $error, 3);
            if ($socket === false) {
                throw new RuntimeException($error !== '' ? $error : 'SMTP is unavailable');
            }

            $read = static function () use ($socket): string {
                $line = '';
                do {
                    $line = fgets($socket);
                    if ($line === false) {
                        throw new RuntimeException('Empty SMTP reply');
                    }
                } while (isset($line[3]) && $line[3] === '-');

                return $line;
            };
            $write = static function (string $command) use ($socket, $read): void {
                fwrite($socket, $command . "\r\n");
                $reply = $read();
                if ($reply === '' || ($reply[0] !== '2' && $reply[0] !== '3')) {
                    throw new RuntimeException(trim($reply));
                }
            };

            $read();
            $write('EHLO mini-spotify');
            $write('MAIL FROM:<' . $this->from . '>');
            $write('RCPT TO:<' . $to . '>');
            $write('DATA');
            $subject = str_replace(["\r", "\n"], '', $subject);
            $text = str_replace("\n.", "\n..", $text);
            fwrite(
                $socket,
                'From: ' . $this->from . "\r\n"
                . 'To: ' . $to . "\r\n"
                . 'Subject: ' . $subject . "\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
                . $text . "\r\n.\r\n",
            );
            $reply = $read();
            if ($reply === '' || $reply[0] !== '2') {
                throw new RuntimeException(trim($reply));
            }
            fwrite($socket, "QUIT\r\n");
            fclose($socket);
        }
    }
