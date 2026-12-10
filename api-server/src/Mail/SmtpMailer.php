<?php

    declare(strict_types=1);

    namespace App\Mail;

    use PHPMailer\PHPMailer\Exception as MailException;
    use PHPMailer\PHPMailer\PHPMailer;
    use RuntimeException;

    readonly class SmtpMailer implements IMailer
    {
        public function __construct(
            private string $host,
            private int    $port,
            private string $from,
        ) {}

        public static function fromEnv(): self
        {
            $host = getenv('MAIL_HOST');
            $port = getenv('MAIL_PORT');
            $from = getenv('MAIL_FROM');
            if (!is_string($host) || $host === '' || !is_string($port) || (int) $port <= 0 || !is_string($from) || $from === '') {
                throw new RuntimeException('MAIL_HOST, MAIL_PORT and MAIL_FROM are required');
            }

            return new self($host, (int) $port, $from);
        }

        public function send(string $to, string $subject, string $text): void
        {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = $this->host;
                $mail->Port = $this->port;
                $mail->SMTPAuth = false;
                $mail->SMTPAutoTLS = false;
                $mail->CharSet = PHPMailer::CHARSET_UTF8;
                $mail->setFrom($this->from);
                $mail->addAddress($to);
                $mail->Subject = $subject;
                $mail->Body = $text;
                $mail->send();
            } catch (MailException $e) {
                throw new RuntimeException($e->getMessage(), 0, $e);
            }
        }
    }
