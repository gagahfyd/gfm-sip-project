# ERD Alignment Audit

**Prepared on:** 2026-11-30

---

## 1. Executive Summary
A read‑only audit was performed to compare the current **GFM SIP** Laravel implementation against the authoritative ERD documented in `reference.md`. The audit reveals that the project is still at the very early stage of data‑model implementation:
- **0 entities fully match** the ERD.
- **1 entity (`pengguna`) mismatches** the ERD specification.
- **18 entities are completely missing** from the codebase, migrations, and database.
- All business rules defined in the ERD are **not implemented** in the current code.

These gaps must be addressed before any functional module (e.g., the Client Master Data module) can be built.

---

## 2. Current Implementation Overview
| Area | Observation |
|------|--------------|
| **Authentication tables** | `users` table exists (migration `0001_01_01_000000_create_users_table.php`). Columns: `id`, `name`, `email`, `email_verified_at`, `password`, timestamps, remember token. No `status` column, role stored in a separate enum column `role` added later via migration `2026_11_30_000001_add_role_to_users_table.php`.
| **Models** | Only `User.php` exists. No other Eloquent models for the 18 remaining ERD entities.
| **Migrations** | Only `users`, `password_reset_tokens`, and `sessions` tables are present. No migrations for `pengguna`, `klien`, `vendor`, etc.
| **Seeders / Factories** | `UserSeeder` provides three starter users. No seeders for other entities.
| **Middleware / Authorization** | `EnsureUserHasRole` checks against the `role` enum values (`admin`, `direktur`, `penerima_lapangan`).
| **Routes / Controllers** | Authentication routes and controllers only. No resource routes for any business entities.
| **Tests** | Existing tests cover authentication only.

---

## 3. Entity‑by‑Entity Comparison
| ERD Entity | Expected Table / PK | Current Table | Status | Comments |
|------------|--------------------|---------------|--------|----------|
| **pengguna** | `pengguna` (PK `id_pengguna`) | `users` | **MISMATCH** | Column names, primary key name, missing `status` column, role enum values differ (`admin`,`direktur`,`penerima_lapangan` vs `admin`,`direktur`,`penerima_lapangan` – role values match, but PK and table name differ). |
| **klien** | `klien` (PK `id_klien`) | – | **MISSING** | No migration, model, or seeder. |
| **vendor** | `vendor` (PK `id_vendor`) | – | **MISSING** | – |
| **tenaga_kerja** | `tenaga_kerja` (PK `id_tenaga_kerja`) | – | **MISSING** | – |
| **transaksi_pengadaan** | `transaksi_pengadaan` (PK `id_transaksi`) | – | **MISSING** | – |
| **detail_pengadaan** | `detail_pengadaan` (PK `id_detail_pengadaan`) | – | **MISSING** | – |
| **penawaran_vendor** | `penawaran_vendor` (PK `id_penawaran`) | – | **MISSING** | – |
| **kontrak** | `kontrak` (PK `id_kontrak`) | – | **MISSING** | – |
| **invoice** | `invoice` (PK `id_invoice`) | – | **MISSING** | – |
| **pembayaran** | `pembayaran` (PK `id_pembayaran`) | – | **MISSING** | – |
| **kuitansi** | `kuitansi` (PK `id_kuitansi`) | – | **MISSING** | – |
| **purchase_order** | `purchase_order` (PK `id_po`) | – | **MISSING** | – |
| **detail_purchase_order** | `detail_purchase_order` (PK `id_detail_po`) | – | **MISSING** | – |
| **penerimaan_barang** | `penerimaan_barang` (PK `id_penerimaan`) | – | **MISSING** | – |
| **detail_penerimaan** | `detail_penerimaan` (PK `id_detail_penerimaan`) | – | **MISSING** | – |
| **ketidaksesuaian** | `ketidaksesuaian` (PK `id_ketidaksesuaian`) | – | **MISSING** | – |
| **tindak_lanjut** | `tindak_lanjut` (PK `id_tindak_lanjut`) | – | **MISSING** | – |
| **pks** | `pks` (PK `id_pks`) | – | **MISSING** | – |
| **penempatan_sdm** | `penempatan_sdm` (PK `id_penempatan`) | – | **MISSING** | – |

**Summary:**
- MATCH: 0
- MISMATCH: 1 (`pengguna`)
- MISSING: 18
- NEEDS DECISION: 0

---

## 4. User Entity and Authentication Gap Analysis
| Aspect | ERD Specification (`pengguna`) | Current Implementation (`users`) | Gap |
|--------|--------------------------------|--------------------------------|-----|
| Table name | `pengguna` | `users` | Different name – migration would need to rename or create a new table. |
| Primary key | `id_pengguna` (BIGINT) | `id` (auto‑increment BIGINT) | Column name mismatch. |
| Columns | `nama` (VARCHAR(100)), `username` (VARCHAR(50)), `password` (VARCHAR(255)), `role` (ENUM), `status` (BOOLEAN) | `name`, `email`, `email_verified_at`, `password`, `remember_token` | Missing `username`, `status`; `email` used as login identifier instead of `username`; `role` enum values match but column name is `role` (OK). |
| Role enum values | `admin`, `direktur`, `penerima_lapangan` | Same values (via added migration) | OK.
| Status flag | BOOLEAN `status` (active/inactive) | **Absent** | Needs new column. |
| Authentication flow | Uses `username` + `password` | Uses `email` + `password` | Login identifier differs; would require adjustments to LoginRequest validation and Auth controller. |
| Middleware | `EnsureUserHasRole` expects `role` column on the user model | Works with current `users` table but will need to map to `pengguna` once renamed. |

**Impact Assessment**
- Renaming the table to `pengguna` and adjusting the primary key column name will require a **new migration** that renames the table and columns while preserving existing data.
- Adding `username` and `status` columns will require a migration with **default values** for existing records.
- Changing login to use `username` means updating `LoginRequest.php`, the login view, and the authentication guard configuration.
- All existing seed data must be migrated to the new schema (populate `username` from existing `email` or a deterministic value, set `status` to `true`).
- No code that depends on the old `users` table name other than authentication is present, so impact is limited to auth subsystem.

---

## 5. Column‑Level Discrepancies (selected examples)
| Entity | Column | ERD Spec | Current Impl. | Status |
|--------|--------|----------|---------------|--------|
| pengguna | `nama` | VARCHAR(100) | `name` (VARCHAR) | **MISMATCH** – different column name. |
| pengguna | `username` | VARCHAR(50) | **MISSING** |
| pengguna | `status` | BOOLEAN | **MISSING** |
| pengguna | `role` | ENUM('admin','direktur','penerima_lapangan') | ENUM present via migration `add_role_to_users_table` |
| klien | `nama_perusahaan` | VARCHAR(150) | **MISSING** |
| vendor | `jenis_vendor` | ENUM('barang','jasa','keduanya') | **MISSING** |
| transaksi_pengadaan | `status_transaksi` | ENUM (unspecified) | **MISSING** |
| ... | ... | ... | ... | ... |

*All 18 missing entities have **complete column‑level mismatches** because they do not exist at all.*

---

## 6. Primary Key & Foreign Key Analysis
- **Primary Keys:** Only `users.id` exists (auto‑increment BIGINT). All ERD entities require explicit PK names (`id_pengguna`, `id_klien`, …). Naming convention mismatch.
- **Foreign Keys:** No foreign‑key constraints are defined in the current schema aside from the Laravel default `sessions.user_id`. All relationships defined in Section 4 of the ERD (e.g., `transaksi_pengadaan.id_klien → klien.id_klien`) are absent.
- **Unique Constraints for 1:1 relations** (e.g., `kontrak.id_transaksi` UNIQUE) are missing.

---

## 7. Relationship & Cardinality Analysis
Since only the `users` table exists, **no relationships** are present. Consequently, every cardinality defined in the ERD (1:N, 1:1, etc.) is currently **NOT IMPLEMENTED**.

---

## 8. Nullability & Default Value Analysis
The ERD specifies many nullable vs. non‑nullable attributes (e.g., `tanggal_penerimaan` nullable, `status` non‑nullable). Because the tables are missing, nullability cannot be compared for 18 entities. For `pengguna`, the ERD marks all columns **non‑nullable** except where explicitly noted, whereas the existing `users` migration makes `email_verified_at` nullable and omits `status`. This is a **MISMATCH**.

---

## 9. Business Rule Implementation Status
| Business Rule (from ERD / PRD) | Current Implementation | Status |
|--------------------------------|------------------------|--------|
| 1 N detail_pengadaan per transaksi_pengadaan | No tables/logic | **NOT IMPLEMENTED** |
| 1 N penawaran_vendor per detail_pengadaan | – | **NOT IMPLEMENTED** |
| Exactly one penawaran selected per detail before contract | – | **NOT IMPLEMENTED** |
| 1 1 kontrak per transaksi | – | **NOT IMPLEMENTED** |
| 1 1 invoice per kontrak | – | **NOT IMPLEMENTED** |
| 1 N pembayaran per invoice | – | **NOT IMPLEMENTED** |
| 1 1 kuitansi per pembayaran | – | **NOT IMPLEMENTED** |
| 1 1 penerimaan_barang per purchase_order | – | **NOT IMPLEMENTED** |
| Goods receipt is single (no partial) | – | **NOT IMPLEMENTED** |
| Discrepancy follow‑up records allowed | – | **NOT IMPLEMENTED** |
| Worker cannot have two active placements | – | **NOT IMPLEMENTED** |
| Field staff cannot see buying/selling prices | UI hides pricing, but no backend restriction | **PARTIALLY IMPLEMENTED** (UI hide only) |
| … (other rules) | – | **NOT IMPLEMENTED** |

Overall: **0 rules implemented**, **1 partially implemented**, the rest **not implemented**.

---

## 10. Existing Components That Can Be Preserved
- **Application Shell** (layout, header, sidebar, UI components) – fully aligned with UI guidelines and can be reused for all future modules.
- **Authentication framework** (Laravel auth scaffolding, rate‑limiting, session handling) – functional; only table/schema rename is needed.
- **Role‑based middleware** (`EnsureUserHasRole`) – matches ERD role values; will continue to work after table adjustments.
- **User seeder** – provides three starter accounts; can be adapted to populate `pengguna` after migration.
- **Tests for authentication** – can be kept after schema changes with minor updates.

---

## 11. Required Corrections (high‑level)
1. **Rename `users` table to `pengguna`** and change primary key column to `id_pengguna`.
2. **Add missing columns** to `pengguna`: `username` (VARCHAR(50)), `status` (BOOLEAN, default true), rename `name` → `nama`.
3. **Create migrations** for the remaining 18 entities with exact column specifications, data types, nullability, defaults, and ENUM definitions as defined in `reference.md`.
4. **Define foreign‑key constraints** and UNIQUE indexes for 1:1 relationships.
5. **Generate corresponding Eloquent models** (e.g., `Klien`, `Vendor`, `TransaksiPengadaan`, …) with proper `$table` and `$primaryKey` properties.
6. **Implement relationship methods** (`hasMany`, `belongsTo`, `hasOne`) matching the cardinalities.
7. **Update seeders / factories** for initial data (especially for `pengguna` to migrate existing accounts).
8. **Adjust authentication flow** to use `username` instead of `email` if that is required by the business rule; otherwise keep `email` but ensure `username` column is populated and unique.
9. **Add backend authorization checks** to prevent field‑staff from accessing price fields (currently only UI hides them).
10. **Write feature tests** for each entity’s CRUD and for the business‑rule constraints.

---

## 12. Migration & Data Preservation Risks
- Renaming the `users` table and altering primary key names will break any existing foreign keys that reference `users.id` (none currently, but future modules may add them). Use a *rename table* migration to preserve data.
- Adding `username` and `status` columns requires a default for existing rows; choose a deterministic username (e.g., the existing email prefix) and set `status = true`.
- Introducing 18 new tables will increase database size; initial migrations should be run on a **fresh development database** to avoid accidental data loss.
- Ensure that the new ENUM definitions are compatible with the MySQL version used (MySQL 8.4 supports native ENUM).
- All future code must reference the exact column names defined in the ERD; any deviation will cause mismatches later.

---

## 13. Recommended Implementation Sequence
1. **User Entity Alignment** – migration to rename table/columns, update seeder, adjust login flow.
2. **Create Core Master Tables** – `klien`, `vendor`, `tenaga_kerja` (these have no downstream FK dependencies).
3. **Create Transactional Tables** – `transaksi_pengadaan`, `detail_pengadaan`, `penawaran_vendor` (requires FK to `klien` and `pengguna`).
4. **Create Contract‑Invoice‑Payment Chain** – `kontrak`, `invoice`, `pembayaran`, `kuitansi`.
5. **Create Purchase‑Order‑Receiving Chain** – `purchase_order`, `detail_purchase_order`, `penerimaan_barang`, `detail_penerimaan`.
6. **Create Discrepancy & Follow‑up Tables** – `ketidaksesuaian`, `tindak_lanjut`.
7. **Create PKS & Penempatan Tables** – `pks`, `penempatan_sdm`.
8. **Add Eloquent Models & Relationship Methods** for each entity.
9. **Implement Business‑Rule Logic** (validation, selection constraints, role‑based price hiding).
10. **Write/Update Tests** for each module.
11. **Iteratively seed data** and perform integration testing.

---

## 14. Decisions Requiring Project Owner Approval
- **Choice of login identifier** – keep `email` (current) or switch to `username` as defined in the ERD?
- **Data migration strategy** for existing user accounts (whether to keep current passwords and map them to the new `pengguna` table automatically).
- **Timing for bulk table creation** – whether to introduce all 18 tables in a single massive migration or stage them per functional module.
- **Whether to retain the existing `users` table as a legacy alias** (e.g., create a view `users` → `pengguna`) to minimise code changes in third‑party packages.
- **Explicit handling of the `status` flag** for user deactivation – UI flow and admin interfaces need to be defined.

---

**Audit Completion**
- **Document created:** `docs/ERD_ALIGNMENT_AUDIT.md`
- **Entities matched / mismatched / missing:** 0 / 1 / 18
- **Business rules:** 0 implemented, 1 partially, 30+ not implemented.
- **Code or database modifications performed:** **None** (read‑only audit).
- **Next step:** Review the above findings and approve the migration/implementation plan.
