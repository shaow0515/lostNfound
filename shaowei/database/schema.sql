-- Module owner: Ng Shao Wei.
-- Found Items tables. The shared installer creates claim identities first.

CREATE TABLE IF NOT EXISTS `found_items` (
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

CREATE TABLE IF NOT EXISTS found_item_details (
    found_item_id INT UNSIGNED NOT NULL PRIMARY KEY,
    payload JSON NOT NULL,
    FOREIGN KEY (found_item_id)
        REFERENCES found_items(id)
        ON DELETE CASCADE
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;
