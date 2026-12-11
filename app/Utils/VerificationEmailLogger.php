<?php

declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

final class VerificationEmailLogger
{
    /** @var string */
    private $logFilePath;

    public function __construct(?string $logFilePath = null)
    {
        $this->logFilePath = $logFilePath ?? dirname(__DIR__) . '/log/email-verification.log';
    }

    public function send(string $recipient, string $verificationUrl): void
    {
        $directory = dirname($this->logFilePath);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the verification email log directory.');
        }

        $entry = json_encode([
            'sent_at' => date(DATE_ATOM),
            'recipient' => $recipient,
            'subject' => 'Vérifiez votre adresse e-mail',
            'verification_url' => $verificationUrl,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $handle = fopen($this->logFilePath, 'ab');
        if ($handle === false) {
            throw new RuntimeException('Unable to write the verification email log.');
        }

        $locked = false;
        try {
            if (!chmod($this->logFilePath, 0600)) {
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
}
