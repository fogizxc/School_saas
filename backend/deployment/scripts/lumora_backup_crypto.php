<?php
/**
 * Lumora Multi-School SaaS — Cryptographic Backup Engine (V2 Authenticated Encryption)
 * 
 * Provides AES-256-GCM AEAD encryption and decryption for database backups.
 * Authenticates ciphertext, IV/nonce, format metadata, and KDF parameters.
 * Retains backward-compatible support for legacy V1 (AES-256-CBC) when explicitly authorized.
 */

declare(strict_types=1);

const V2_MAGIC = "LUMORA_V2_ENC\0";
const PBKDF2_ITERATIONS = 200000;
const KEY_LEN = 32; // 256 bits
const NONCE_LEN = 12; // 96 bits for GCM
const SALT_LEN = 32; // 256 bits salt

function printUsage(): void {
    echo "Usage:\n";
    echo "  Encrypt (V2): php lumora_backup_crypto.php encrypt <input_file> <output_enc> <passphrase> <db_name>\n";
    echo "  Decrypt (V2): php lumora_backup_crypto.php decrypt <input_enc> <output_file> <passphrase> <db_name>\n";
    echo "  Decrypt Legacy (V1): php lumora_backup_crypto.php decrypt-v1 <input_enc> <output_file> <passphrase> <raw_sha256>\n";
    exit(1);
}

function deriveKey(string $passphrase, string $salt, int $iterations): string {
    return hash_pbkdf2('sha256', $passphrase, $salt, $iterations, KEY_LEN, true);
}

function encryptV2(string $inputFile, string $outputEnc, string $passphrase, string $dbName): void {
    if (!file_exists($inputFile)) {
        fwrite(STDERR, "Error: Input file does not exist: $inputFile\n");
        exit(1);
    }

    $plaintext = file_get_contents($inputFile);
    if ($plaintext === false) {
        fwrite(STDERR, "Error: Failed to read input file.\n");
        exit(1);
    }

    $salt = random_bytes(SALT_LEN);
    $nonce = random_bytes(NONCE_LEN);
    $key = deriveKey($passphrase, $salt, PBKDF2_ITERATIONS);

    $timestamp = gmdate('Y-m-d\TH:i:s\Z');
    $aadArray = [
        'format' => 'V2',
        'cipher' => 'aes-256-gcm',
        'kdf' => 'pbkdf2-sha256',
        'iterations' => PBKDF2_ITERATIONS,
        'database' => $dbName,
        'timestamp' => $timestamp,
        'plain_size' => strlen($plaintext),
        'plain_sha256' => hash('sha256', $plaintext),
    ];
    $aad = json_encode($aadArray, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    $tag = '';
    $ciphertext = openssl_encrypt(
        $plaintext,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $nonce,
        $tag,
        $aad,
        16
    );

    if ($ciphertext === false || strlen($tag) !== 16) {
        fwrite(STDERR, "Error: Encryption failed: " . openssl_error_string() . "\n");
        exit(1);
    }

    // Binary bundle packaging:
    // [MAGIC: 14 bytes][SALT: 32 bytes][NONCE: 12 bytes][TAG: 16 bytes][AAD_LEN: uint32 4 bytes][AAD: N bytes][CIPHERTEXT]
    $aadLen = pack('N', strlen($aad));
    $bundle = V2_MAGIC . $salt . $nonce . $tag . $aadLen . $aad . $ciphertext;

    if (file_put_contents($outputEnc, $bundle) === false) {
        fwrite(STDERR, "Error: Failed to write encrypted output file: $outputEnc\n");
        exit(1);
    }

    // Write accompanying manifest
    $manifestPath = preg_replace('/\.enc$/', '', $outputEnc) . '.manifest.json';
    $manifest = [
        'format_version' => 'V2',
        'cipher' => 'aes-256-gcm',
        'kdf' => 'pbkdf2-sha256',
        'kdf_iterations' => PBKDF2_ITERATIONS,
        'salt_hex' => bin2hex($salt),
        'nonce_hex' => bin2hex($nonce),
        'tag_hex' => bin2hex($tag),
        'aad' => $aadArray,
        'encrypted_size_bytes' => strlen($bundle),
        'encrypted_sha256' => hash('sha256', $bundle),
        'authenticated' => true,
        'timestamp' => $timestamp,
        'database' => $dbName,
    ];
    file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    echo "V2 Encrypted backup successfully created: $outputEnc\n";
    echo "Authenticated Tag (128-bit): " . bin2hex($tag) . "\n";
    echo "Manifest written: $manifestPath\n";
}

function decryptV2(string $inputEnc, string $outputFile, string $passphrase, string $expectedDb): void {
    if (!file_exists($inputEnc)) {
        fwrite(STDERR, "Error: Input encrypted file does not exist: $inputEnc\n");
        exit(1);
    }

    $bundle = file_get_contents($inputEnc);
    if ($bundle === false) {
        fwrite(STDERR, "Error: Failed to read encrypted backup file.\n");
        exit(1);
    }

    $magicLen = strlen(V2_MAGIC);
    if (strlen($bundle) < ($magicLen + SALT_LEN + NONCE_LEN + 16 + 4)) {
        fwrite(STDERR, "CRITICAL ERROR: Encrypted backup is truncated or invalid format.\n");
        exit(2);
    }

    $magic = substr($bundle, 0, $magicLen);
    if ($magic !== V2_MAGIC) {
        fwrite(STDERR, "CRITICAL ERROR: Invalid backup magic header. Expected V2 authenticated backup.\n");
        exit(2);
    }

    $offset = $magicLen;
    $salt = substr($bundle, $offset, SALT_LEN);
    $offset += SALT_LEN;
    $nonce = substr($bundle, $offset, NONCE_LEN);
    $offset += NONCE_LEN;
    $tag = substr($bundle, $offset, 16);
    $offset += 16;
    $aadLenData = substr($bundle, $offset, 4);
    $offset += 4;
    $aadLen = unpack('N', $aadLenData)[1];

    if (strlen($bundle) < ($offset + $aadLen)) {
        fwrite(STDERR, "CRITICAL ERROR: Truncated AAD metadata header.\n");
        exit(2);
    }

    $aad = substr($bundle, $offset, $aadLen);
    $offset += $aadLen;
    $ciphertext = substr($bundle, $offset);

    // Verify AAD metadata
    try {
        $meta = json_decode($aad, true, 512, JSON_THROW_ON_ERROR);
    } catch (\Throwable $e) {
        fwrite(STDERR, "CRITICAL ERROR: Invalid or corrupted AAD metadata JSON.\n");
        exit(2);
    }

    if (($meta['database'] ?? '') !== $expectedDb) {
        fwrite(STDERR, "CRITICAL ERROR: Database identifier mismatch! Backup is for '{$meta['database']}', attempted restore to '{$expectedDb}'.\n");
        exit(3);
    }

    $iterations = (int)($meta['iterations'] ?? PBKDF2_ITERATIONS);
    $key = deriveKey($passphrase, $salt, $iterations);

    // Authenticated Decryption with AEAD Tag Verification
    $plaintext = openssl_decrypt(
        $ciphertext,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $nonce,
        $tag,
        $aad
    );

    if ($plaintext === false) {
        fwrite(STDERR, "CRITICAL SECURITY ERROR: Cryptographic authentication failure! Invalid key, tampered ciphertext, or corrupted tag.\n");
        exit(4);
    }

    // Verify plaintext hash against authenticated AAD
    $actualSha256 = hash('sha256', $plaintext);
    if ($actualSha256 !== ($meta['plain_sha256'] ?? '')) {
        fwrite(STDERR, "CRITICAL SECURITY ERROR: Decrypted payload checksum mismatch with authenticated header!\n");
        exit(5);
    }

    if (file_put_contents($outputFile, $plaintext) === false) {
        fwrite(STDERR, "Error: Failed to write decrypted output file: $outputFile\n");
        exit(1);
    }

    echo "SUCCESS: Cryptographic authentication and decryption passed!\n";
    echo "Verified Database: {$meta['database']}\n";
    echo "Verified Timestamp: {$meta['timestamp']}\n";
    echo "Verified SHA256: $actualSha256\n";
}

function decryptV1(string $inputEnc, string $outputFile, string $passphrase, string $expectedSha): void {
    if (!file_exists($inputEnc)) {
        fwrite(STDERR, "Error: Input encrypted file does not exist: $inputEnc\n");
        exit(1);
    }

    echo "[WARNING] Restoring LEGACY V1 (AES-256-CBC) backup.\n";
    echo "[WARNING] Legacy backups are NOT CRYPTOGRAPHICALLY AUTHENTICATED.\n";

    // Decrypt using OpenSSL CLI or PHP
    $cmd = sprintf(
        "openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 -in %s -out %s -pass pass:%s 2>&1",
        escapeshellarg($inputEnc),
        escapeshellarg($outputFile),
        escapeshellarg($passphrase)
    );

    exec($cmd, $out, $ret);
    if ($ret !== 0 || !file_exists($outputFile)) {
        fwrite(STDERR, "ERROR: Legacy V1 decryption failed.\n" . implode("\n", $out) . "\n");
        exit(1);
    }

    if ($expectedSha !== '') {
        $actualSha = hash_file('sha256', $outputFile);
        if ($actualSha !== $expectedSha) {
            unlink($outputFile);
            fwrite(STDERR, "ERROR: Legacy raw SHA-256 checksum mismatch!\n");
            exit(2);
        }
        echo "Legacy SHA-256 checksum matched.\n";
    }
}

// CLI Dispatcher
$action = $argv[1] ?? '';
switch ($action) {
    case 'encrypt':
        if ($argc < 6) printUsage();
        encryptV2($argv[2], $argv[3], $argv[4], $argv[5]);
        break;
    case 'decrypt':
        if ($argc < 6) printUsage();
        decryptV2($argv[2], $argv[3], $argv[4], $argv[5]);
        break;
    case 'decrypt-v1':
        if ($argc < 5) printUsage();
        decryptV1($argv[2], $argv[3], $argv[4], $argv[5] ?? '');
        break;
    default:
        printUsage();
}
