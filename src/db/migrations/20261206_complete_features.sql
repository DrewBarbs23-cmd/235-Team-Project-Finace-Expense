-- Add features without dropping or replacing existing records.
ALTER TABLE Bills ADD COLUMN IF NOT EXISTS paid_on DATE NULL;
CREATE TABLE IF NOT EXISTS Password_Resets (
    token_hash CHAR(64) NOT NULL PRIMARY KEY,
    user_id INT NOT NULL,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    INDEX (user_id), INDEX (expires_at)
) ENGINE=InnoDB;
