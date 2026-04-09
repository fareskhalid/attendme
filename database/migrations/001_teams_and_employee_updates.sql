-- Apply to an existing DB (backup first). If a statement fails because the object
-- already exists, skip that line and continue.

USE attendance_db;

CREATE TABLE IF NOT EXISTS teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO teams (name) VALUES
    ('Social Media'),
    ('Web Development'),
    ('Mobile Development');

ALTER TABLE users ADD COLUMN team_id INT NULL AFTER employment_type;
ALTER TABLE users ADD CONSTRAINT fk_users_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL;
