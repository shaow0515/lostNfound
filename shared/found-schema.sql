CREATE TABLE IF NOT EXISTS team_claim_identities (
    team_user_id VARCHAR(64) NOT NULL PRIMARY KEY,
    claim_user_id INT UNSIGNED NOT NULL UNIQUE,
    FOREIGN KEY (claim_user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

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
