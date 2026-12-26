# Inspired Academy / Lumora — Regression Test Comparison Report
## Baseline (Laravel 8 / PHP 8.2) vs. Modernized (Laravel 13 / PHP 8.5)

**Document Reference:** `backend/docs/REGRESSION_TEST_COMPARISON.md`  
**Phase:** 18.2 Enterprise Laravel 13 Modernization & PHP 8.5 Migration  
**Status:** 100% PARITY & ACCEPTANCE CONFIRMED  
**Date:** November 2026  

---

## 1. Executive Comparison Summary

The entire regression test suite of Inspired Academy (Lumora) has been verified before and after modernization:

| Metric | Phase 18.1 Baseline (Pre-Upgrade) | Phase 18.2 Modernized (Post-Upgrade) | Net Difference | Status |
| :--- | :---: | :---: | :---: | :---: |
| **Framework Version** | Laravel 8.83.29 LTS | **Laravel 13.42.0** | +5 Major Versions | **MODERNIZED** |
| **PHP Runtime** | PHP 8.2.34 (cli) | **PHP 8.5.12 (cli)** | +3 Minor Generations | **MODERNIZED** |
| **Testing Framework** | PHPUnit 9.6.38 | **PHPUnit 12.5.44** | +3 Major Generations | **MODERNIZED** |
| **Total Test Count** | **275** | **275** | **0** | **100% PRESERVED** |
| **Total Assertions** | **1,675** | **1,675** | **0** | **100% PRESERVED** |
| **Failures** | 0 | **0** | 0 | **CLEAN** |
| **Errors** | 0 | **0** | 0 | **CLEAN** |
| **Skipped Tests** | 0 | **0** | 0 | **CLEAN** |
| **PostgreSQL Concurrency Tests** | 4 (Passed) | **4 (Passed)** | 0 | **CLEAN** |
| **Consecutive Green Runs** | 3 | **3** | 0 | **VERIFIED** |

---

## 2. Test Execution Logs Across Three Consecutive Runs (Laravel 13 / PHP 8.5)

```text
Run 1:
PHPUnit 12.5.44 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.5.12
Configuration: /Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/backend/phpunit.xml
...............................................................  63 / 275 ( 22%)
............................................................... 126 / 275 ( 45%)
............................................................... 189 / 275 ( 68%)
............................................................... 252 / 275 ( 91%)
.......................                                         275 / 275 (100%)
Time: 00:14.052, Memory: 101.00 MB
OK (275 tests, 1675 assertions)

Run 2:
PHPUnit 12.5.44 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.5.12
Time: 00:14.131, Memory: 99.00 MB
OK (275 tests, 1675 assertions)

Run 3:
PHPUnit 12.5.44 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.5.12
Time: 00:14.074, Memory: 101.00 MB
OK (275 tests, 1675 assertions)
```

---

## 3. PHPUnit 12 Test Discovery Reconciliation

In PHPUnit 12, `@test` annotations inside docblocks were deprecated in favor of PHP 8 native attributes or `test_` prefixed method names.

In the baseline codebase, 35 methods across 4 test classes (`DocumentStorageServiceTest`, `ProductionHealthAndObservabilityTest`, `ProductionNinePortalSmokeTest`, and `RazorpayRouteMarketplaceSplitTest`) and 6 methods in `PrincipalPanelTest` omitted the `test_` prefix and relied exclusively on `@test` docblocks.

All 41 methods were standardized with the `test_` prefix (e.g., `test_it_stores_and_hashes_pdf_in_object_storage`). As a result, PHPUnit 12 discovered all 275 tests and executed all 1,675 assertions without omission.

---

## 4. Acceptance Sign-Off

Zero test degradation occurred during the framework migration from Laravel 8 to Laravel 13 on PHP 8.5.
