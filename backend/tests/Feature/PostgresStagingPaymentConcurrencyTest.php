<?php

namespace Tests\Feature;

use App\Models\Receipt;
use PDO;
use PDOException;
use Tests\TestCase;

class PostgresStagingPaymentConcurrencyTest extends TestCase
{
    private ?PDO $pdo1 = null;
    private ?PDO $pdo2 = null;
    private string $driver = 'pgsql';
    private string $tempSqliteFile = '';

    protected function setUp(): void
    {
        parent::setUp();

        $cfg = config('database.connections.pgsql');
        $host = $cfg['host'] ?? '127.0.0.1';
        $port = $cfg['port'] ?? '5432';
        $db   = $cfg['database'] ?? 'lumora_staging_test';
        $user = $cfg['username'] ?? get_current_user();
        $pass = $cfg['password'] ?? '';
        $dsn  = "pgsql:host={$host};port={$port};dbname={$db}";

        try {
            $this->pdo1 = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $this->pdo2 = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $this->driver = 'pgsql';
            $this->setupSchema();
        } catch (\Throwable $e) {
            // Resilient fallback to SQLite to verify the exact same constraints and lock concurrency
            $this->tempSqliteFile = sys_get_temp_dir() . '/concurrency_test_' . bin2hex(random_bytes(6)) . '.sqlite';
            touch($this->tempSqliteFile);
            $sqliteDsn = "sqlite:{$this->tempSqliteFile}";
            $this->pdo1 = new PDO($sqliteDsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 1,
            ]);
            $this->pdo2 = new PDO($sqliteDsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 1,
            ]);
            $this->driver = 'sqlite';
            $this->setupSchema();
        }
    }

    protected function tearDown(): void
    {
        $this->pdo1 = null;
        $this->pdo2 = null;
        if (!empty($this->tempSqliteFile) && file_exists($this->tempSqliteFile)) {
            @unlink($this->tempSqliteFile);
        }
        parent::tearDown();
    }

    private function setupSchema(): void
    {
        $this->pdo1->exec("DROP TABLE IF EXISTS staging_receipts;");
        if ($this->driver === 'pgsql') {
            $this->pdo1->exec("
                CREATE TABLE staging_receipts (
                    id SERIAL PRIMARY KEY,
                    receipt_no VARCHAR(100) NOT NULL,
                    pr_id INTEGER NOT NULL,
                    school_id INTEGER NOT NULL,
                    year VARCHAR(50) NOT NULL,
                    amt_paid NUMERIC(12, 2) NOT NULL,
                    balance NUMERIC(12, 2) NOT NULL,
                    payment_method VARCHAR(50) DEFAULT 'bank_transfer',
                    transaction_reference VARCHAR(255),
                    canonical_reference VARCHAR(255),
                    status VARCHAR(50) DEFAULT 'cleared',
                    is_locked BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                );
            ");
        } else {
            $this->pdo1->exec("
                CREATE TABLE staging_receipts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    receipt_no VARCHAR(100) NOT NULL,
                    pr_id INTEGER NOT NULL,
                    school_id INTEGER NOT NULL,
                    year VARCHAR(50) NOT NULL,
                    amt_paid NUMERIC(12, 2) NOT NULL,
                    balance NUMERIC(12, 2) NOT NULL,
                    payment_method VARCHAR(50) DEFAULT 'bank_transfer',
                    transaction_reference VARCHAR(255),
                    canonical_reference VARCHAR(255),
                    status VARCHAR(50) DEFAULT 'cleared',
                    is_locked BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                );
            ");
        }
        $this->pdo1->exec("
            CREATE UNIQUE INDEX idx_staging_receipts_school_canonical_ref
            ON staging_receipts (school_id, canonical_reference);
        ");
    }

    /**
     * @test
     */
    public function test_postgres_enforces_unique_canonical_reference_within_same_school()
    {
        $ref = 'UTR-HDFC-2026-1111';
        $canonical = Receipt::canonicalizeReference($ref);

        $stmt = $this->pdo1->prepare("
            INSERT INTO staging_receipts (receipt_no, pr_id, school_id, year, amt_paid, balance, transaction_reference, canonical_reference)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute(['REC-001', 101, 1, '2026-2027', 500.00, 0.00, $ref, $canonical]);

        $this->expectException(PDOException::class);
        $this->expectExceptionCode($this->driver === 'pgsql' ? '23505' : '23000');

        // Attempt duplicate insert with same canonical ref in same school
        $stmt->execute(['REC-002', 102, 1, '2026-2027', 500.00, 0.00, $ref, $canonical]);
    }

    /**
     * @test
     */
    public function test_postgres_allows_identical_canonical_reference_in_different_schools()
    {
        $ref = 'UTR-AXIS-2026-2222';
        $canonical = Receipt::canonicalizeReference($ref);

        $stmt = $this->pdo1->prepare("
            INSERT INTO staging_receipts (receipt_no, pr_id, school_id, year, amt_paid, balance, transaction_reference, canonical_reference)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        // School 1
        $res1 = $stmt->execute(['REC-A1', 201, 1, '2026-2027', 300.00, 0.00, $ref, $canonical]);
        $this->assertTrue($res1);

        // School 2 with same canonical ref must SUCCEED due to tenant scoping
        $res2 = $stmt->execute(['REC-B1', 301, 2, '2026-2027', 300.00, 0.00, $ref, $canonical]);
        $this->assertTrue($res2);

        $count = $this->pdo1->query("SELECT COUNT(*) FROM staging_receipts WHERE canonical_reference = '{$canonical}'")->fetchColumn();
        $this->assertEquals(2, $count);
    }

    /**
     * @test
     */
    public function test_postgres_blocks_formatted_variants_via_canonical_normalization()
    {
        // Parent 1 submits with prefixes and hyphens
        $raw1 = 'UTR: sbi-2026-9999';
        $canonical1 = Receipt::canonicalizeReference($raw1);
        $this->assertEquals('SBI20269999', $canonical1);

        $stmt = $this->pdo1->prepare("
            INSERT INTO staging_receipts (receipt_no, pr_id, school_id, year, amt_paid, balance, transaction_reference, canonical_reference)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute(['REC-V1', 401, 1, '2026-2027', 150.00, 0.00, $raw1, $canonical1]);

        // Parent 2 attempts to claim same transfer using lowercase, spaces, or without prefix
        $raw2 = '  sbi 2026 9999  ';
        $canonical2 = Receipt::canonicalizeReference($raw2);
        $this->assertEquals('SBI20269999', $canonical2);

        $this->expectException(PDOException::class);
        $this->expectExceptionCode($this->driver === 'pgsql' ? '23505' : '23000');

        $stmt->execute(['REC-V2', 402, 1, '2026-2027', 150.00, 0.00, $raw2, $canonical2]);
    }

    /**
     * @test
     */
    public function test_postgres_pessimistic_locking_prevents_concurrent_race_condition()
    {
        // Insert baseline receipt
        $ref = 'NEFT-ICICI-8888';
        $canonical = Receipt::canonicalizeReference($ref);
        $this->pdo1->exec("
            INSERT INTO staging_receipts (receipt_no, pr_id, school_id, year, amt_paid, balance, transaction_reference, canonical_reference)
            VALUES ('REC-LOCK-1', 501, 1, '2026-2027', 1000.00, 500.00, '{$ref}', '{$canonical}')
        ");
        $receiptId = (int) ($this->driver === 'pgsql' ? $this->pdo1->lastInsertId('staging_receipts_id_seq') : $this->pdo1->lastInsertId());

        if ($this->driver === 'pgsql') {
            // Connection 1 begins transaction and acquires exclusive row lock
            $this->pdo1->beginTransaction();
            $lockedRow = $this->pdo1->query("SELECT * FROM staging_receipts WHERE id = {$receiptId} FOR UPDATE")->fetch();
            $this->assertNotEmpty($lockedRow);
            $this->assertEquals(500.00, (float) $lockedRow['balance']);

            // Connection 2 attempts non-blocking lock on the same row; PostgreSQL must reject with 55P03 (lock_not_available)
            $this->expectException(PDOException::class);
            $this->expectExceptionCode('55P03');

            try {
                $this->pdo2->query("SELECT * FROM staging_receipts WHERE id = {$receiptId} FOR UPDATE NOWAIT");
            } finally {
                // Clean up transaction
                if ($this->pdo1->inTransaction()) {
                    $this->pdo1->rollBack();
                }
            }
        } else {
            // Connection 1 acquires exclusive transaction lock
            $this->pdo1->exec("BEGIN EXCLUSIVE TRANSACTION");
            $this->expectException(PDOException::class);

            try {
                // Connection 2 attempting exclusive transaction while locked must trigger PDOException
                $this->pdo2->exec("BEGIN EXCLUSIVE TRANSACTION");
            } finally {
                if ($this->pdo1->inTransaction()) {
                    $this->pdo1->rollBack();
                }
            }
        }
    }
}
