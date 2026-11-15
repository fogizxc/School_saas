<?php

namespace Tests\Feature;

use Tests\TestCase;

class BackupCryptographyIntegrityTest extends TestCase
{
    private string $cryptoScript;
    private string $tempDir;
    private string $passphrase = "SecureMasterKey2026!Lumora#Enterprise";

    protected function setUp(): void
    {
        parent::setUp();
        $this->cryptoScript = base_path('deployment/scripts/lumora_backup_crypto.php');
        $this->tempDir = sys_get_temp_dir() . '/backup_test_' . bin2hex(random_bytes(8));
        mkdir($this->tempDir, 0700, true);
    }

    protected function tearDown(): void
    {
        // Cleanup temp files
        $files = glob($this->tempDir . '/*');
        if ($files) {
            foreach ($files as $file) {
                @unlink($file);
            }
        }
        @rmdir($this->tempDir);
        parent::tearDown();
    }

    private function runCrypto(array $args): array
    {
        $cmd = array_merge([PHP_BINARY, $this->cryptoScript], $args);
        $escaped = array_map('escapeshellarg', $cmd);
        $commandLine = implode(' ', $escaped) . ' 2>&1';

        exec($commandLine, $output, $returnCode);
        return [
            'code' => $returnCode,
            'output' => implode("\n", $output),
        ];
    }

    public function test_v2_backup_encrypt_and_decrypt_with_correct_key(): void
    {
        $input = $this->tempDir . '/payload.sql.gz';
        $enc = $this->tempDir . '/payload.enc';
        $dec = $this->tempDir . '/restored.sql.gz';
        $payload = "CREATE TABLE test_canary (id int, name text); INSERT INTO test_canary VALUES (1, 'canary_data');";
        file_put_contents($input, $payload);

        // 1. Encrypt
        $encResult = $this->runCrypto(['encrypt', $input, $enc, $this->passphrase, 'lumora_staging']);
        $this->assertSame(0, $encResult['code'], "Encryption failed: " . $encResult['output']);
        $this->assertFileExists($enc);
        $this->assertFileExists($this->tempDir . '/payload.manifest.json');

        // 2. Decrypt
        $decResult = $this->runCrypto(['decrypt', $enc, $dec, $this->passphrase, 'lumora_staging']);
        $this->assertSame(0, $decResult['code'], "Decryption failed: " . $decResult['output']);
        $this->assertFileExists($dec);
        $this->assertSame($payload, file_get_contents($dec));
    }

    public function test_v2_backup_rejects_wrong_key(): void
    {
        $input = $this->tempDir . '/payload.sql.gz';
        $enc = $this->tempDir . '/payload.enc';
        $dec = $this->tempDir . '/restored.sql.gz';
        file_put_contents($input, "SECRET FINANCIAL DATA");

        $this->runCrypto(['encrypt', $input, $enc, $this->passphrase, 'lumora_staging']);

        // Attempt decrypt with wrong key
        $decResult = $this->runCrypto(['decrypt', $enc, $dec, 'WrongPassword123!', 'lumora_staging']);
        $this->assertNotSame(0, $decResult['code']);
        $this->assertStringContainsString('Cryptographic authentication failure', $decResult['output']);
        $this->assertFileDoesNotExist($dec);
    }

    public function test_v2_backup_rejects_modified_ciphertext(): void
    {
        $input = $this->tempDir . '/payload.sql.gz';
        $enc = $this->tempDir . '/payload.enc';
        $dec = $this->tempDir . '/restored.sql.gz';
        file_put_contents($input, "AUTHENTIC DATABASE CONTENT");

        $this->runCrypto(['encrypt', $input, $enc, $this->passphrase, 'lumora_staging']);

        // Tamper with ciphertext (flip a byte near end)
        $bundle = file_get_contents($enc);
        $tampered = substr($bundle, 0, -5) . chr(ord(substr($bundle, -5, 1)) ^ 0xFF) . substr($bundle, -4);
        file_put_contents($enc, $tampered);

        $decResult = $this->runCrypto(['decrypt', $enc, $dec, $this->passphrase, 'lumora_staging']);
        $this->assertNotSame(0, $decResult['code']);
        $this->assertStringContainsString('Cryptographic authentication failure', $decResult['output']);
        $this->assertFileDoesNotExist($dec);
    }

    public function test_v2_backup_rejects_modified_authentication_tag(): void
    {
        $input = $this->tempDir . '/payload.sql.gz';
        $enc = $this->tempDir . '/payload.enc';
        $dec = $this->tempDir . '/restored.sql.gz';
        file_put_contents($input, "FINANCIAL RECORDS");

        $this->runCrypto(['encrypt', $input, $enc, $this->passphrase, 'lumora_staging']);

        // Magic = 14 bytes, Salt = 32 bytes, Nonce = 12 bytes -> Tag starts at offset 58
        $bundle = file_get_contents($enc);
        $tagOffset = 14 + 32 + 12;
        $tamperedTag = substr($bundle, 0, $tagOffset) . chr(ord($bundle[$tagOffset]) ^ 0x01) . substr($bundle, $tagOffset + 1);
        file_put_contents($enc, $tamperedTag);

        $decResult = $this->runCrypto(['decrypt', $enc, $dec, $this->passphrase, 'lumora_staging']);
        $this->assertNotSame(0, $decResult['code']);
        $this->assertStringContainsString('Cryptographic authentication failure', $decResult['output']);
        $this->assertFileDoesNotExist($dec);
    }

    public function test_v2_backup_rejects_database_mismatch(): void
    {
        $input = $this->tempDir . '/payload.sql.gz';
        $enc = $this->tempDir . '/payload.enc';
        $dec = $this->tempDir . '/restored.sql.gz';
        file_put_contents($input, "SCHOOL DATA");

        $this->runCrypto(['encrypt', $input, $enc, $this->passphrase, 'lumora_staging']);

        // Attempt decrypt with different database name
        $decResult = $this->runCrypto(['decrypt', $enc, $dec, $this->passphrase, 'malicious_target_db']);
        $this->assertNotSame(0, $decResult['code']);
        $this->assertStringContainsString('Database identifier mismatch', $decResult['output']);
        $this->assertFileDoesNotExist($dec);
    }

    public function test_v2_backup_rejects_truncated_file(): void
    {
        $enc = $this->tempDir . '/truncated.enc';
        $dec = $this->tempDir . '/restored.sql.gz';
        file_put_contents($enc, "LUMORA_V2_ENC\0short");

        $decResult = $this->runCrypto(['decrypt', $enc, $dec, $this->passphrase, 'lumora_staging']);
        $this->assertNotSame(0, $decResult['code']);
        $this->assertStringContainsString('truncated', strtolower($decResult['output']));
        $this->assertFileDoesNotExist($dec);
    }
}
