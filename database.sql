-- ============================================================
-- Smartphone Addiction Prediction System - Database Schema v3
-- Adds wellness_score to predictions + streaks table
-- Run these ALTER statements if you already have the DB,
-- OR drop and re-import the full schema below.
-- ============================================================

-- ── OPTION A: Already have the DB? Run just these: ──────────
ALTER TABLE predictions ADD COLUMN IF NOT EXISTS wellness_score INT DEFAULT 0;

CREATE TABLE IF NOT EXISTS streaks (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    current_streak  INT DEFAULT 0,
    longest_streak  INT DEFAULT 0,
    last_pred_date  DATE DEFAULT NULL,
    total_badges    INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── OPTION B: Fresh install — full schema below ─────────────

-- CREATE DATABASE IF NOT EXISTS smartphone_addiction;
-- USE smartphone_addiction;
--
-- DROP TABLE IF EXISTS streaks;
-- DROP TABLE IF EXISTS predictions;
-- DROP TABLE IF EXISTS users;
--
-- CREATE TABLE IF NOT EXISTS users (
--     id          INT AUTO_INCREMENT PRIMARY KEY,
--     username    VARCHAR(100) NOT NULL UNIQUE,
--     email       VARCHAR(150) NOT NULL UNIQUE,
--     password    VARCHAR(255) NOT NULL,
--     role        ENUM('admin','user') DEFAULT 'user',
--     created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
-- );
--
-- CREATE TABLE IF NOT EXISTS predictions (
--     id                      INT AUTO_INCREMENT PRIMARY KEY,
--     user_id                 INT NOT NULL,
--     age                     INT,
--     daily_screen_time_hours FLOAT,
--     social_media_hours      FLOAT,
--     gaming_hours            FLOAT,
--     work_study_hours        FLOAT,
--     sleep_hours             FLOAT,
--     notifications_per_day   INT,
--     app_opens_per_day       INT,
--     weekend_screen_time     FLOAT,
--     gender                  VARCHAR(20),
--     stress_level            VARCHAR(20),
--     academic_work_impact    VARCHAR(5),
--     prediction_result       INT,
--     prediction_status       VARCHAR(20),
--     confidence              FLOAT,
--     wellness_score          INT DEFAULT 0,
--     created_at              DATETIME DEFAULT CURRENT_TIMESTAMP,
--     FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
-- );
--
-- CREATE TABLE IF NOT EXISTS streaks (
--     id              INT AUTO_INCREMENT PRIMARY KEY,
--     user_id         INT NOT NULL UNIQUE,
--     current_streak  INT DEFAULT 0,
--     longest_streak  INT DEFAULT 0,
--     last_pred_date  DATE DEFAULT NULL,
--     total_badges    INT DEFAULT 0,
--     FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
-- );
--
-- INSERT INTO users (username, email, password, role) VALUES
-- ('admin', 'admin@smartpredict.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');