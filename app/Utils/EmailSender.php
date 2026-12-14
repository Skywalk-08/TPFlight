<?php

declare(strict_types=1);

namespace App\Utils;

use App\Utils\Config;
use RuntimeException;

final class EmailSender
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function send(string $to, string $subject, string $htmlBody, string $textBody = ''): void
    {
        $transport = $this->config->get('mail.transport', 'mail');

        if ($transport === 'smtp') {
            $this->sendViaSmtp($to, $subject, $htmlBody, $textBody);
        } elseif ($transport === 'log') {
            $this->sendViaLog($to, $subject, $htmlBody, $textBody);
        } else {
            $this->sendViaMail($to, $subject, $htmlBody, $textBody);
        }
    }

    private function sendViaMail(string $to, string $subject, string $htmlBody, string $textBody): void
    {
        $fromEmail = $this->config->get('mail.from_email', 'noreply@example.com');
        $fromName = $this->config->get('mail.from_name', 'Application');

        $headers = [
            'From: ' . $this->formatAddress($fromName, $fromEmail),
            'Reply-To: ' . $this->formatAddress($fromName, $fromEmail),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'X-Mailer: PHP/' . phpversion(),
        ];

        $mailResult = @mail($to, $subject, $htmlBody, implode("\r\n", $headers), '-f' . $fromEmail);

        if (!$mailResult) {
            throw new RuntimeException('Failed to send email via PHP mail() function.');
        }
    }

    private function sendViaLog(string $to, string $subject, string $htmlBody, string $textBody): void
    {
        $logFilePath = dirname(__DIR__, 2) . '/log/email-verification.log';
        $directory = dirname($logFilePath);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the verification email log directory.');
        }

        $entry = json_encode([
            'sent_at' => date(DATE_ATOM),
            'recipient' => $to,
            'subject' => $subject,
            'html_body' => $htmlBody,
            'text_body' => $textBody,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $handle = fopen($logFilePath, 'ab');
        if ($handle === false) {
            throw new RuntimeException('Unable to write the verification email log.');
        }

        $locked = false;
        try {
            if (!chmod($logFilePath, 0600)) {
                throw new RuntimeException('Unable to restrict access to the verification email log.');
            }

            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the verification email log.');
            }
            $locked = true;

            $line = $entry . PHP_EOL;
            $offset = 0;
            $length = strlen($line);
            while ($offset < $length) {
                $written = fwrite($handle, substr($line, $offset));
                if ($written === false || $written === 0) {
                    throw new RuntimeException('Unable to write the verification email log.');
                }
                $offset += $written;
            }
        } finally {
            if ($locked) {
                flock($handle, LOCK_UN);
            }
            fclose($handle);
        }
    }

    private function sendViaSmtp(string $to, string $subject, string $htmlBody, string $textBody): void
    {
        $host = $this->config->get('mail.smtp_host');
        $port = $this->config->get('mail.smtp_port', 587);
        $username = $this->config->get('mail.smtp_username');
        $password = $this->config->get('mail.smtp_password');
        $encryption = $this->config->get('mail.smtp_encryption', 'tls');
        $fromEmail = $this->config->get('mail.from_email', 'noreply@example.com');
        $fromName = $this->config->get('mail.from_name', 'Application');

        if (!$host || !$username || !$password) {
            throw new RuntimeException('SMTP configuration incomplete. Please check mail.smtp_host, mail.smtp_username, and mail.smtp_password.');
        }

        $socket = @fsockopen(
            ($encryption === 'ssl' ? 'ssl://' : '') . $host,
            $port,
            $errno,
            $errstr,
            30
        );

        if (!$socket) {
            throw new RuntimeException("Unable to connect to SMTP server: $errstr ($errno)");
        }

        stream_set_timeout($socket, 30);

        if ($encryption === 'tls') {
            $this->smtpCommand($socket, 'EHLO ' . gethostname());
            $this->smtpCommand($socket, 'STARTTLS');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Failed to enable TLS encryption.');
            }
            $this->smtpCommand($socket, 'EHLO ' . gethostname());
        } elseif ($encryption === 'ssl') {
            $this->smtpCommand($socket, 'EHLO ' . gethostname());
        } else {
            $this->smtpCommand($socket, 'HELO ' . gethostname());
        }

        $this->smtpCommand($socket, 'AUTH LOGIN');
        $this->smtpCommand($socket, base64_encode($username));
        $this->smtpCommand($socket, base64_encode($password));

        $this->smtpCommand($socket, 'MAIL FROM:<' . $fromEmail . '>');
        $this->smtpCommand($socket, 'RCPT TO:<' . $to . '>');
        $this->smtpCommand($socket, 'DATA');

        $message = $this->buildMessage($to, $subject, $htmlBody, $textBody, $fromName, $fromEmail);
        $this->smtpCommand($socket, $message . "\r\n.");

        $this->smtpCommand($socket, 'QUIT');
        fclose($socket);
    }

    private function smtpCommand($socket, string $command): string
    {
        fwrite($socket, $command . "\r\n");
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (preg_match('/^\d{3} /', $line)) {
                break;
            }
        }

        $code = (int) substr($response, 0, 3);
        if ($code >= 400) {
            throw new RuntimeException("SMTP error ($code): $response");
        }

        return $response;
    }

    private function buildMessage(string $to, string $subject, string $htmlBody, string $textBody, string $fromName, string $fromEmail): string
    {
        $boundary = '----=' . md5(uniqid((string) time(), true));
        $from = $this->formatAddress($fromName, $fromEmail);

        $headers = [
            'From: ' . $from,
            'To: ' . $to,
            'Subject: ' . $subject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: PHP/' . phpversion(),
        ];

        $body = [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            $textBody ?: strip_tags($htmlBody),
            '',
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            $htmlBody,
            '',
            '--' . $boundary . '--',
        ];

        return implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $body);
    }

    private function formatAddress(string $name, string $email): string
    {
        if (preg_match('/[,\r\n"]/', $name)) {
            $name = '"' . str_replace('"', '\\"', $name) . '"';
        }
        return $name . ' <' . $email . '>';
    }
}