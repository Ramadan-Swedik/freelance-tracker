# Database Design Document — Freelance Client & Invoice Tracker

## 1. Architecture Overview

The database consists of **4 business tables (3NF) plus Laravel's framework tables**, running on **MySQL** with **Laravel 13** and **Laravel Fortify**.

- **Naming Conventions:** Standard Laravel conventions throughout (`id` `BIGINT UNSIGNED AUTO_INCREMENT` primary keys, `name`, `password`, `created_at` and `updated_at` timestamps, and Fortify's built-in two-factor authentication columns on `users`).
- **Currency & Precision:** All monetary values are stored in Libyan Dinars (**LYD**, `د.ل`) using `DECIMAL(12, 3)` to represent 1,000 dirhams per dinar without floating-point rounding errors.
- **Data Isolation:** Every client belongs to a single freelancer (`clients.user_id -> users.id`). Projects and invoices inherit ownership transitively through `clients` and `projects`.
- **Referential Integrity (NFR5):** Foreign keys enforce `ON DELETE CASCADE` down the ownership hierarchy (`users` -> `clients` -> `projects` -> `invoices`), and fixed lowercase `ENUM` values enforce valid project and invoice states matching `resources/js/types/status.ts`.

---

## 2. Entity-Relationship Overview

```
users (1) ──────< (0..*) clients (1) ──────< (0..*) projects (1) ──────< (0..*) invoices
```

| Parent Table | Child Table | Foreign Key                          | Relationship | On Delete |
| ------------ | ----------- | ------------------------------------ | ------------ | --------- |
| `users`      | `clients`   | `clients.user_id -> users.id`        | 1 : N        | `CASCADE` |
| `clients`    | `projects`  | `projects.client_id -> clients.id`   | 1 : N        | `CASCADE` |
| `projects`   | `invoices`  | `invoices.project_id -> projects.id` | 1 : N        | `CASCADE` |

---

## 3. Core Business Tables (4 Tables — 3NF)

### 3.1 `users`

Stores freelancer accounts authenticated via Laravel Fortify (registration, password reset, Bcrypt hashing, and optional TOTP two-factor authentication). Matches `0001_01_01_000000_create_users_table.php` and `2025_08_14_170933_add_two_factor_columns_to_users_table.php`.

| Column                      | Type              | Constraints            | Description                             |
| --------------------------- | ----------------- | ---------------------- | --------------------------------------- |
| `id`                        | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Primary key                             |
| `name`                      | `VARCHAR(255)`    | `NOT NULL`             | Freelancer display name                 |
| `email`                     | `VARCHAR(255)`    | `NOT NULL`, `UNIQUE`   | Login email address                     |
| `email_verified_at`         | `TIMESTAMP`       | `NULL`                 | Default Laravel starter column (unused) |
| `password`                  | `VARCHAR(255)`    | `NOT NULL`             | Bcrypt-hashed password (NFR2)           |
| `two_factor_secret`         | `TEXT`            | `NULL`                 | Encrypted Fortify 2FA secret            |
| `two_factor_recovery_codes` | `TEXT`            | `NULL`                 | Encrypted Fortify 2FA recovery codes    |
| `two_factor_confirmed_at`   | `TIMESTAMP`       | `NULL`                 | Timestamp when 2FA setup was confirmed  |
| `remember_token`            | `VARCHAR(100)`    | `NULL`                 | Remember-me session token               |
| `created_at`                | `TIMESTAMP`       | `NULL`                 | Record creation timestamp               |
| `updated_at`                | `TIMESTAMP`       | `NULL`                 | Record last-update timestamp            |

---

### 3.2 `clients`

Stores clients managed by each freelancer (FR2).

| Column       | Type              | Constraints                                     | Description                                                               |
| ------------ | ----------------- | ----------------------------------------------- | ------------------------------------------------------------------------- |
| `id`         | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT`                          | Primary key                                                               |
| `user_id`    | `BIGINT UNSIGNED` | `NOT NULL`, `FK -> users(id) ON DELETE CASCADE` | Owning freelancer (per-freelancer data isolation)                         |
| `name`       | `VARCHAR(255)`    | `NOT NULL`                                      | Client full name                                                          |
| `email`      | `VARCHAR(255)`    | `NULL`, `UNIQUE(user_id, email)`                | Client email; unique per freelancer (MySQL allows multiple `NULL` values) |
| `phone`      | `VARCHAR(255)`    | `NULL`                                          | Client phone number                                                       |
| `company`    | `VARCHAR(255)`    | `NULL`                                          | Client company or organization name (nullable, approved in PR #32)        |
| `created_at` | `TIMESTAMP`       | `NULL`                                          | Record creation timestamp                                                 |
| `updated_at` | `TIMESTAMP`       | `NULL`                                          | Record last-update timestamp                                              |

**Indexes & Constraints:**

- `PRIMARY KEY (id)`
- `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE`
- `UNIQUE KEY clients_user_id_email_unique (user_id, email)`

---

### 3.3 `projects`

Stores projects linked to a specific client (FR3).

| Column        | Type                          | Constraints                                       | Description                                                                 |
| ------------- | ----------------------------- | ------------------------------------------------- | --------------------------------------------------------------------------- |
| `id`          | `BIGINT UNSIGNED`             | `PK`, `AUTO_INCREMENT`                            | Primary key                                                                 |
| `client_id`   | `BIGINT UNSIGNED`             | `NOT NULL`, `FK -> clients(id) ON DELETE CASCADE` | Associated client                                                           |
| `title`       | `VARCHAR(255)`                | `NOT NULL`                                        | Project title                                                               |
| `description` | `TEXT`                        | `NULL`                                            | Optional project details                                                    |
| `status`      | `ENUM('active', 'completed')` | `NOT NULL`, `DEFAULT 'active'`                    | Lowercase status matching `ProjectStatus` in `resources/js/types/status.ts` |
| `created_at`  | `TIMESTAMP`                   | `NULL`                                            | Record creation timestamp                                                   |
| `updated_at`  | `TIMESTAMP`                   | `NULL`                                            | Record last-update timestamp                                                |

**Indexes & Constraints:**

- `PRIMARY KEY (id)`
- `FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE`
- `INDEX projects_status_index (status)`

---

### 3.4 `invoices`

Stores invoices linked to a specific project (FR4, FR5, FR6, FR7, FR8).

| Column       | Type                                          | Constraints                                        | Description                                                                 |
| ------------ | --------------------------------------------- | -------------------------------------------------- | --------------------------------------------------------------------------- |
| `id`         | `BIGINT UNSIGNED`                             | `PK`, `AUTO_INCREMENT`                             | Primary key                                                                 |
| `project_id` | `BIGINT UNSIGNED`                             | `NOT NULL`, `FK -> projects(id) ON DELETE CASCADE` | Associated project                                                          |
| `amount`     | `DECIMAL(12, 3)`                              | `NOT NULL`                                         | Invoice total in LYD (`د.ل`), 3 decimal places                              |
| `due_date`   | `DATE`                                        | `NOT NULL`                                         | Payment due date                                                            |
| `status`     | `ENUM('draft', 'pending', 'paid', 'overdue')` | `NOT NULL`, `DEFAULT 'draft'`                      | Lowercase status matching `InvoiceStatus` in `resources/js/types/status.ts` |
| `created_at` | `TIMESTAMP`                                   | `NULL`                                             | Record creation timestamp                                                   |
| `updated_at` | `TIMESTAMP`                                   | `NULL`                                             | Record last-update timestamp                                                |

**Indexes & Constraints:**

- `PRIMARY KEY (id)`
- `FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE`
- `INDEX invoices_status_due_date_index (status, due_date)` (supports the nightly 00:00 overdue check in FR7 and dashboard overdue sum in FR5)

---

## 4. Third Normal Form (3NF) Verification

- **1NF:** Every column holds atomic values with no repeating groups.
- **2NF:** All 4 business tables use a single-column surrogate primary key (`id`), so no partial dependencies exist.
- **3NF:** No non-key attribute depends on another non-key attribute:
    - `projects` references `client_id` rather than duplicating client details or `user_id`.
    - `invoices` references `project_id` rather than duplicating project/client details or `user_id`.
    - Derived aggregates (`totalClients`, `overdueSum`, `projects_count`, `invoices_count`) are computed dynamically via queries rather than stored redundantly.

---

## 5. Laravel Framework Tables

The following built-in framework tables are defined in `database/migrations/` and managed by Laravel:

| Table                   | Migration File                             | Purpose                                                                                                                                                        |
| ----------------------- | ------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `password_reset_tokens` | `0001_01_01_000000_create_users_table.php` | Stores temporary tokens for Fortify password resets (`email` PK, `token`, `created_at`).                                                                       |
| `sessions`              | `0001_01_01_000000_create_users_table.php` | Database-backed user sessions and timeout tracking (NFR2) (`id` PK, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`).                        |
| `cache`                 | `0001_01_01_000001_create_cache_table.php` | Application cache storage (`key` PK, `value`, `expiration`).                                                                                                   |
| `cache_locks`           | `0001_01_01_000001_create_cache_table.php` | Atomic cache locks (`key` PK, `owner`, `expiration`).                                                                                                          |
| `jobs`                  | `0001_01_01_000002_create_jobs_table.php`  | Queued background jobs (`id` PK, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`).                                                 |
| `job_batches`           | `0001_01_01_000002_create_jobs_table.php`  | Batched job tracking (`id` PK, `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at`). |
| `failed_jobs`           | `0001_01_01_000002_create_jobs_table.php`  | Failed queued job logs (`id` PK, `uuid` unique, `connection`, `queue`, `payload`, `exception`, `failed_at`).                                                   |

_(Laravel also automatically maintains the `migrations` table to track applied migrations.)_
