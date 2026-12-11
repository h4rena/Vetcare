-- Email verification for accounts and pending email changes (SQLite).

ALTER TABLE user ADD COLUMN email_verified_at TEXT;

-- Existing accounts are considered verified to avoid locking current demo users.
UPDATE user SET email_verified_at = CURRENT_TIMESTAMP WHERE email_verified_at IS NULL;

CREATE TABLE IF NOT EXISTS email_verification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    new_email TEXT,
    token_hash TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verification_token_hash
    ON email_verification(token_hash);
CREATE INDEX IF NOT EXISTS idx_email_verification_user_id
    ON email_verification(user_id);
