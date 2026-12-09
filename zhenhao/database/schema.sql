-- ============================================================================
-- TULFMS — Ownership Claim Verification and Handover Management
-- Database creation and table creation script (MySQL 8 / MariaDB 10.4+)
--
-- Author: [Your Full Name]
-- Module: BMIT3173 Integrative Programming — Module 4
--
-- HOW TO RUN (Laragon MySQL 8.4.3 on port 3307)
--   C:\Users\User\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root -h 127.0.0.1 -P 3307 < database\schema.sql
--   XAMPP alternative: C:\xampp\mysql\bin\mysql.exe -u root -P 3307 < database\schema.sql
--
-- WARNING
--   This development script drops the Module 4 tables before recreating them.
--   Do not run it against a database that contains data you need to keep.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `tulfms_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `tulfms_db`;

SET NAMES utf8mb4;
SET time_zone = '+08:00';

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `api_request_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `handovers`;
DROP TABLE IF EXISTS `collection_arrangements`;
DROP TABLE IF EXISTS `claim_status_history`;
DROP TABLE IF EXISTS `claim_evidence`;
DROP TABLE IF EXISTS `ownership_claims`;
DROP TABLE IF EXISTS `found_items`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Users
-- Shared identity table. Module 1 owns the account lifecycle; Module 4 uses
-- the role and profile fields for authorization and handover records.
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('student', 'staff', 'admin') NOT NULL DEFAULT 'student',
    `phone` VARCHAR(30) NULL DEFAULT NULL,
    `student_staff_id` VARCHAR(50) NULL DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Found items
-- Local mirror of Module 3's found-item records. Module 4 reads these through
-- the Found Item API and updates only the lifecycle status on approval and
-- handover (unclaimed -> reserved -> claimed).
-- ----------------------------------------------------------------------------
CREATE TABLE `found_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `item_name` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `found_location` VARCHAR(150) NOT NULL,
    `found_date` DATE NOT NULL,
    `photo_path` VARCHAR(255) NULL DEFAULT NULL,
    `status` ENUM('unclaimed', 'reserved', 'claimed', 'archived') NOT NULL DEFAULT 'unclaimed',
    `registered_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_found_items_status` (`status`),
    KEY `idx_found_items_found_date` (`found_date`),
    KEY `idx_found_items_category` (`category`),
    KEY `idx_found_items_registered_by` (`registered_by`),
    CONSTRAINT `fk_found_items_registered_by`
        FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Ownership claims
-- The aggregate root of Module 4. Item fields are snapshotted at submission so
-- the claim remains auditable if Module 3 later edits or archives the item.
-- ----------------------------------------------------------------------------
CREATE TABLE `ownership_claims` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `claim_reference` VARCHAR(20) NULL DEFAULT NULL,
    `found_item_id` INT UNSIGNED NOT NULL,
    `claimant_id` INT UNSIGNED NOT NULL,
    `status` ENUM(
        'submitted',
        'under_review',
        'approved',
        'rejected',
        'collection_arranged',
        'handed_over'
    ) NOT NULL DEFAULT 'submitted',
    `item_name` VARCHAR(150) NOT NULL,
    `item_description` TEXT NOT NULL,
    `found_location` VARCHAR(150) NOT NULL,
    `found_date` DATE NULL DEFAULT NULL,
    `claimant_description` TEXT NOT NULL,
    `proof_details` TEXT NOT NULL,
    `lost_date` DATE NULL DEFAULT NULL,
    `lost_location` VARCHAR(150) NULL DEFAULT NULL,
    `contact_phone` VARCHAR(30) NOT NULL,
    `decision_remarks` TEXT NULL DEFAULT NULL,
    `verified_by` INT UNSIGNED NULL DEFAULT NULL,
    `verified_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ownership_claims_reference` (`claim_reference`),
    KEY `idx_ownership_claims_status` (`status`),
    KEY `idx_ownership_claims_claimant` (`claimant_id`),
    KEY `idx_ownership_claims_found_item` (`found_item_id`),
    KEY `idx_ownership_claims_created_at` (`created_at`),
    CONSTRAINT `fk_ownership_claims_found_item`
        FOREIGN KEY (`found_item_id`) REFERENCES `found_items` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_ownership_claims_claimant`
        FOREIGN KEY (`claimant_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_ownership_claims_verifier`
        FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Claim evidence
-- Metadata for privately stored uploads. The physical file lives under
-- storage/evidence/{claim_id}/ outside the web root; file_path is relative to
-- storage/ and is never rendered as a public URL.
-- ----------------------------------------------------------------------------
CREATE TABLE `claim_evidence` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `claim_id` INT UNSIGNED NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `stored_name` VARCHAR(100) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `uploaded_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_claim_evidence_claim` (`claim_id`),
    KEY `idx_claim_evidence_uploader` (`uploaded_by`),
    CONSTRAINT `fk_claim_evidence_claim`
        FOREIGN KEY (`claim_id`) REFERENCES `ownership_claims` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_claim_evidence_uploader`
        FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Claim status history
-- Append-only audit trail written by ClaimWorkflow::transitionTo(). Rows are
-- never updated by the application, which is why the timeline is trustworthy.
-- ----------------------------------------------------------------------------
CREATE TABLE `claim_status_history` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `claim_id` INT UNSIGNED NOT NULL,
    `from_status` ENUM(
        'submitted',
        'under_review',
        'approved',
        'rejected',
        'collection_arranged',
        'handed_over'
    ) NULL DEFAULT NULL,
    `to_status` ENUM(
        'submitted',
        'under_review',
        'approved',
        'rejected',
        'collection_arranged',
        'handed_over'
    ) NOT NULL,
    `changed_by` INT UNSIGNED NULL DEFAULT NULL,
    `remarks` TEXT NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_claim_history_claim` (`claim_id`, `created_at`),
    KEY `idx_claim_history_actor` (`changed_by`),
    CONSTRAINT `fk_claim_history_claim`
        FOREIGN KEY (`claim_id`) REFERENCES `ownership_claims` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_claim_history_actor`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Collection arrangements
-- One appointment per approved claim (UNIQUE claim_id).
-- ----------------------------------------------------------------------------
CREATE TABLE `collection_arrangements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `claim_id` INT UNSIGNED NOT NULL,
    `scheduled_at` DATETIME NOT NULL,
    `location` VARCHAR(150) NOT NULL,
    `instructions` TEXT NULL DEFAULT NULL,
    `status` ENUM('scheduled', 'completed', 'cancelled', 'missed') NOT NULL DEFAULT 'scheduled',
    `arranged_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_collection_claim` (`claim_id`),
    KEY `idx_collection_status_schedule` (`status`, `scheduled_at`),
    KEY `idx_collection_arranger` (`arranged_by`),
    CONSTRAINT `fk_collection_claim`
        FOREIGN KEY (`claim_id`) REFERENCES `ownership_claims` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_collection_arranger`
        FOREIGN KEY (`arranged_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Handovers
-- Immutable proof that the item was returned. One handover per claim and per
-- collection appointment.
-- ----------------------------------------------------------------------------
CREATE TABLE `handovers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `claim_id` INT UNSIGNED NOT NULL,
    `collection_arrangement_id` INT UNSIGNED NOT NULL,
    `handed_over_by` INT UNSIGNED NOT NULL,
    `received_by_name` VARCHAR(150) NOT NULL,
    `received_by_id_number` VARCHAR(50) NULL DEFAULT NULL,
    `handover_at` DATETIME NOT NULL,
    `remarks` TEXT NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_handovers_claim` (`claim_id`),
    UNIQUE KEY `uq_handovers_collection` (`collection_arrangement_id`),
    KEY `idx_handovers_date` (`handover_at`),
    KEY `idx_handovers_officer` (`handed_over_by`),
    CONSTRAINT `fk_handovers_claim`
        FOREIGN KEY (`claim_id`) REFERENCES `ownership_claims` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_collection`
        FOREIGN KEY (`collection_arrangement_id`) REFERENCES `collection_arrangements` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_officer`
        FOREIGN KEY (`handed_over_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Notifications
-- Local inbox mirror populated through Module 1's Notification API. request_id
-- is unique so retries from the API client are idempotent.
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `request_id` VARCHAR(64) NULL DEFAULT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `type` VARCHAR(50) NOT NULL DEFAULT 'claim',
    `related_reference` VARCHAR(50) NULL DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_notifications_request` (`request_id`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`),
    KEY `idx_notifications_created_at` (`created_at`),
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- API request log
-- Audit trail for every exposed and mock API call. Deliberately has no foreign
-- keys so logging never blocks or rolls back a business transaction.
-- ----------------------------------------------------------------------------
CREATE TABLE `api_request_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `request_id` VARCHAR(64) NULL DEFAULT NULL,
    `endpoint` VARCHAR(150) NOT NULL,
    `method` VARCHAR(10) NOT NULL,
    `source_module` VARCHAR(50) NOT NULL DEFAULT 'postman',
    `http_status` SMALLINT UNSIGNED NOT NULL,
    `response_status` VARCHAR(20) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_api_logs_request` (`request_id`),
    KEY `idx_api_logs_created_at` (`created_at`),
    KEY `idx_api_logs_endpoint` (`endpoint`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- End of schema.sql
-- Next: run database/seed.sql to insert the demonstration data.
-- ============================================================================
