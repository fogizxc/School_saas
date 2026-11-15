# Inspired Academy / Lumora — Phase 18.2 Baseline Report
## Initial State & Pre-Modernization Test Verification

**Document Reference:** `backend/docs/PHASE_18_2_BASELINE_REPORT.md`  
**Phase:** 18.2 Enterprise Laravel 13 Modernization & PHP 8.5 Migration  
**Branch:** `phase-18.2-laravel-13-modernization`  
**Baseline Git Commit:** `1c1d5f0` (from `phase-18.1-security-closure-and-modernization`)  
**PHP Version:** PHP 8.2.34 (cli) with Zend OPcache v8.2.34  
**Laravel Framework Version:** 8.83.29  
**PostgreSQL Version:** PostgreSQL 16.15 on 127.0.0.1:5432 (Database: `lumora_staging_test`)  
**SQLite Version:** 3.43  
**Node.js / npm Version:** Node v22.23.3 / npm 10.9.9  
**Date:** November 2026  

---

## 1. Executive Baseline Summary

Before any package updates or code modifications for Laravel 13 or PHP 8.5 modernization, the complete Phase 18.1 baseline was verified. The test suite was independently executed three consecutive times without `--filter`.

All 275 tests and 1,675 assertions passed with **0 failures, 0 errors, and 0 skipped tests**, confirming that the starting state is 100% stable, deterministic, and free from pre-existing regressions.

---

## 2. Baseline Test Suite Execution Results

| Run # | Command Executed | Total Tests | Total Assertions | Failures | Errors | Skipped | Incomplete | Time (s) | Memory (MB) | Status |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Run 1** | `./vendor/bin/phpunit` | **275** | **1,675** | **0** | **0** | **0** | **0** | 13.436s | 86.50 MB | **PASS** |
| **Run 2** | `./vendor/bin/phpunit` | **275** | **1,675** | **0** | **0** | **0** | **0** | 13.234s | 87.00 MB | **PASS** |
| **Run 3** | `./vendor/bin/phpunit` | **275** | **1,675** | **0** | **0** | **0** | **0** | 13.326s | 86.50 MB | **PASS** |

**Zero Flaky Tests:** 100% pass rate across all three runs.

---

## 3. Database & Concurrency Verification

All 4 PostgreSQL 16 live concurrency tests in `PostgresStagingPaymentConcurrencyTest.php` executed and passed on localhost:5432:
1. `test_postgres_enforces_unique_canonical_reference_within_same_school`: PASS (3 assertions)
2. `test_postgres_allows_identical_canonical_reference_in_different_schools`: PASS (3 assertions)
3. `test_concurrent_payment_records_serialization_and_locking`: PASS (4 assertions)
4. `test_postgres_atomic_rollback_on_failed_transfer`: PASS (3 assertions)

---

## 4. Git State Verification

```text
Branch: phase-18.2-laravel-13-modernization
Head Commit: 1c1d5f0 docs(phase-18.1): author comprehensive security, preservation, and migration reports
Previous Commit: 2aa499f phase-18.1: establish behavior-preservation baseline
Working Directory: Clean
```

---

## 5. Modernization Target Specifications

- **Target Framework:** Laravel 13.x
- **Target Runtime:** PHP 8.5.12 (installed at `/opt/homebrew/opt/php@8.5`)
- **Modernization Strategy:** Sequential checkpoints ($8 \to 9 \to 10 \to 11 \to 12 \to 13$) with in-place modernization, zero application rewrites, and preservation of all 9 portals.
