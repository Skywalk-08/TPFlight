<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;
use App\Utils\VerificationEmailLogger;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class EmailVerificationTest extends TestCase
{
    public function testVerificationTokenExpiresAndCanOnlyBeUsedOnce(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                email TEXT NOT NULL,
                email_verified_at DATETIME DEFAULT NULL,
                email_verification_token_hash CHAR(64) DEFAULT NULL,
                email_verification_expires_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL
            )'
        );

        $tokenHash = hash('sha256', 'valid-token');
        $db->runQuery(
            'INSERT INTO utilisateur (id, email, email_verification_token_hash, email_verification_expires_at)
             VALUES (1, :email, :token_hash, :expires_at)',
            [
                'email' => 'client@example.test',
                'token_hash' => $tokenHash,
                'expires_at' => '2026-12-12 00:00:00',
            ]
        );
        $users = new UtilisateurModel($db);
        $verifiedAt = '2026-12-11 12:00:00';

        $this->assertTrue($users->verifyEmailToken($tokenHash, $verifiedAt));
        $this->assertFalse($users->verifyEmailToken($tokenHash, $verifiedAt));
        $this->assertSame($verifiedAt, $db->fetchField('SELECT email_verified_at FROM utilisateur WHERE id = 1'));
        $this->assertNull($db->fetchField('SELECT email_verification_token_hash FROM utilisateur WHERE id = 1'));

        $db->runQuery(
            'INSERT INTO utilisateur (id, email, email_verification_token_hash, email_verification_expires_at)
             VALUES (2, :email, :token_hash, :expires_at)',
            [
                'email' => 'expired@example.test',
                'token_hash' => hash('sha256', 'expired-token'),
                'expires_at' => '2026-12-11 11:59:59',
            ]
        );
        $this->assertFalse($users->verifyEmailToken(hash('sha256', 'expired-token'), $verifiedAt));
    }

    public function testResendRotatesTokenAndEnforcesCooldownForUnverifiedAccounts(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                email TEXT NOT NULL,
                email_verified_at DATETIME DEFAULT NULL,
                email_verification_token_hash CHAR(64) DEFAULT NULL,
                email_verification_expires_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL
            )'
        );
        $db->runQuery(
            'INSERT INTO utilisateur (id, email, email_verification_token_hash, email_verification_expires_at)
             VALUES (1, :email, :old_hash, :old_expiry)',
            [
                'email' => 'client@example.test',
                'old_hash' => hash('sha256', 'old-token'),
                'old_expiry' => '2026-12-12 12:00:00',
            ]
        );
        $users = new UtilisateurModel($db);

        $this->assertFalse($users->issueEmailVerificationToken(
            'client@example.test',
            hash('sha256', 'too-soon-token'),
            '2026-12-12 12:01:00',
            '2026-12-12 11:59:00'
        ));
        $this->assertTrue($users->issueEmailVerificationToken(
            'client@example.test',
            hash('sha256', 'new-token'),
            '2026-12-12 12:02:00',
            '2026-12-12 12:01:00'
        ));
        $this->assertSame(
            hash('sha256', 'new-token'),
            $db->fetchField('SELECT email_verification_token_hash FROM utilisateur WHERE id = 1')
        );
        $this->assertFalse($users->issueEmailVerificationToken(
            'unknown@example.test',
            hash('sha256', 'unknown-token'),
            '2026-12-12 12:02:00',
            '2026-12-12 12:01:00'
        ));

        $db->runQuery(
            'INSERT INTO utilisateur (
                id, email, email_verified_at, email_verification_expires_at
             ) VALUES (2, :email, :verified_at, NULL)',
            [
                'email' => 'verified@example.test',
                'verified_at' => '2026-12-11 12:00:00',
            ]
        );
        $this->assertFalse($users->issueEmailVerificationToken(
            'verified@example.test',
            hash('sha256', 'verified-token'),
            '2026-12-12 12:02:00',
            '2026-12-12 12:01:00'
        ));
    }

    public function testChangingEmailClearsItsPreviousVerification(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL,
                email_verified_at DATETIME DEFAULT NULL,
                email_verification_token_hash CHAR(64) DEFAULT NULL,
                email_verification_expires_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL
            )'
        );
        $db->runQuery(
            'INSERT INTO utilisateur (
                id, nom, prenom, email, email_verified_at,
                email_verification_token_hash, email_verification_expires_at
             ) VALUES (1, :nom, :prenom, :email, :verified_at, :token_hash, :expires_at)',
            [
                'nom' => 'Client',
                'prenom' => 'Test',
                'email' => 'old@example.test',
                'verified_at' => '2026-12-11 12:00:00',
                'token_hash' => hash('sha256', 'old-token'),
                'expires_at' => '2026-12-12 12:00:00',
            ]
        );

        $users = new UtilisateurModel($db);
        $this->assertTrue($users->updateProfile(1, 'Client', 'Test', 'new@example.test'));
        $this->assertNull($db->fetchField('SELECT email_verified_at FROM utilisateur WHERE id = 1'));
        $this->assertNull($db->fetchField('SELECT email_verification_token_hash FROM utilisateur WHERE id = 1'));
        $this->assertNull($db->fetchField('SELECT email_verification_expires_at FROM utilisateur WHERE id = 1'));
    }

    public function testVerificationEmailIsWrittenToTheLocalLog(): void
    {
        $directory = sys_get_temp_dir() . '/flight_verification_mail_' . uniqid('', true);
        $logFile = $directory . '/email-verification.log';

        try {
            (new VerificationEmailLogger($logFile))->send(
                'client@example.test',
                'https://example.test/auth/verify-email?token=sample-token'
            );

            $entry = file_get_contents($logFile);
            $this->assertNotFalse($entry);
            $message = json_decode((string) $entry, true, 512, JSON_THROW_ON_ERROR);
            $this->assertIsArray($message);
            $this->assertSame('client@example.test', $message['recipient']);
            $this->assertSame(
                'https://example.test/auth/verify-email?token=sample-token',
                $message['verification_url']
            );
            $permissions = fileperms($logFile);
            $this->assertNotFalse($permissions);
            $this->assertSame(0600, $permissions & 0777);
        } finally {
            if (is_file($logFile)) {
                unlink($logFile);
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    public function testExistingDatabaseCanReceiveTheTokenMigration(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, email TEXT NOT NULL)');
        $db->runQuery(
            'INSERT INTO utilisateur (id, email) VALUES (1, :email)',
            ['email' => 'existing@example.test']
        );

        $migrationPath = dirname(__DIR__, 2)
            . '/migrations/20261211120000_add_email_verification_token.sql';
        $migration = file_get_contents($migrationPath);
        $this->assertNotFalse($migration);
        $db->exec((string) $migration);

        $columns = $db->fetchAll('PRAGMA table_info(utilisateur)');
        $columnNames = array_column($columns, 'name');
        $this->assertContains('email_verification_token_hash', $columnNames);
        $this->assertContains('email_verification_expires_at', $columnNames);
        $this->assertNull(
            $db->fetchField('SELECT email_verification_token_hash FROM utilisateur WHERE id = 1')
        );
        $this->assertNull(
            $db->fetchField('SELECT email_verification_expires_at FROM utilisateur WHERE id = 1')
        );
    }
}
