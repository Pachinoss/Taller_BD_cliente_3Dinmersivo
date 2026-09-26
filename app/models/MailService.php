<?php

use PHPMailer\PHPMailer\PHPMailer;

final class MailService {
    public function send(string $to, string $name, string $subject, string $body): void {
        $autoload = __DIR__ . '/../../vendor/autoload.php';
        if (!is_file($autoload)) throw new RuntimeException('PHPMailer no está instalado');
        require_once $autoload;

        $host = trim((string) Environment::get('SMTP_HOST', 'smtp.mail.me.com'));
        $user = trim((string) Environment::get('SMTP_USER', 'motorperformancemp@icloud.com'));
        $password = (string) Environment::get('SMTP_PASS', '');
        $from = trim((string) Environment::get('MAIL_FROM', $user));
        $port = (string) Environment::get('SMTP_PORT', '587');
        $encryption = strtolower(trim((string) Environment::get('SMTP_ENCRYPTION', 'tls')));
        if ($host === '' || $password === '' || !filter_var($user, FILTER_VALIDATE_EMAIL)
            || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)
            || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535
            || !in_array($encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('Configuración SMTP incompleta o inválida');
        }

        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = (int) $port;
        $mailer->SMTPAuth = true;
        $mailer->Username = $user;
        $mailer->Password = $password;
        $mailer->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Timeout = 15;
        $mailer->CharSet = 'UTF-8';
        $mailer->isHTML(false);
        $mailer->setFrom($from, 'JADRIAN MOTOR PERFORMANCE');
        $mailer->addAddress($to, $name);
        $mailer->Subject = $subject;
        $mailer->Body = $body;
        $mailer->send();
    }
}
