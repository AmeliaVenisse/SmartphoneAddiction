-- ============================================================
-- SmartPredict — Streak System Upgrade Migration
-- Run this in phpMyAdmin > SQL tab if you already have the DB
-- ============================================================

USE smartphone_addiction;

-- Add new columns to streaks table (safe to run even if some exist)
ALTER TABLE streaks
    ADD COLUMN IF NOT EXISTS streak_status    VARCHAR(10) DEFAULT 'active',
    ADD COLUMN IF NOT EXISTS consecutive_bad  INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS shield_available INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS wellness_bonus   INT DEFAULT 0;

-- Reset all streaks to a clean active state (optional)
-- UPDATE streaks SET streak_status='active', consecutive_bad=0;
