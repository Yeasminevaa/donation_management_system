-- ============================================================
-- HopeRelief Donation Platform — Full MySQL Schema
-- Run in phpMyAdmin or via: mysql -u root -p < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `donation_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `donation_db`;

-- ──────────────────────────────────
-- TABLE: campaigns
-- ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `campaigns` (
    `id`               INT(11)         NOT NULL AUTO_INCREMENT,
    `title`            VARCHAR(255)    NOT NULL,
    `description`      TEXT            NOT NULL,
    `image`            VARCHAR(500)    DEFAULT NULL,
    `target_amount`    DECIMAL(12, 2)  NOT NULL,
    `collected_amount` DECIMAL(12, 2)  NOT NULL DEFAULT 0.00,
    `status`           ENUM('Active', 'Completed', 'Rejected') NOT NULL DEFAULT 'Active',
    `is_urgent`        TINYINT(1)      NOT NULL DEFAULT 0,
    `created_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_urgent` (`is_urgent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────
-- TABLE: donations
-- ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `donations` (
    `id`          INT(11)        NOT NULL AUTO_INCREMENT,
    `campaign_id` INT(11)        NOT NULL,
    `donor_name`  VARCHAR(100)   NOT NULL,
    `amount`      DECIMAL(12, 2) NOT NULL,
    `message`     TEXT           DEFAULT NULL,
    `created_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_campaign`   (`campaign_id`),
    INDEX `idx_donor_name` (`donor_name`),
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────
-- TABLE: reports (fraud reports)
-- ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `reports` (
    `id`          INT(11)   NOT NULL AUTO_INCREMENT,
    `campaign_id` INT(11)   NOT NULL,
    `reason`      TEXT      NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_campaign` (`campaign_id`),
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SAMPLE DATA — 5 Campaigns, 20 Donations
-- (Remove this section if you prefer a clean start)
-- ============================================================

INSERT INTO `campaigns` (`title`, `description`, `image`, `target_amount`, `collected_amount`, `status`, `is_urgent`) VALUES
('Emergency Flood Relief — Northern Coast',
 'Devastating floods have swept through the northern coastal towns, leaving over 5,000 families without homes. We need emergency supplies, temporary shelters, clean drinking water, and medical assistance for the affected communities. Your donation will go directly to front-line relief operations managed by local NGO partners.',
 'https://images.unsplash.com/photo-1547683905-f686c993aae5?w=800&q=80',
 100000.00, 73200.00, 'Active', 1),

('Wildfire Recovery — Eastern Province',
 'A series of wildfires have destroyed entire villages in the eastern province. Hundreds of families have been evacuated and lost everything. Donations will fund temporary housing, food distribution, and long-term rebuilding support for the affected community.',
 'https://images.unsplash.com/photo-1602491453631-e2a5ad90a131?w=800&q=80',
 80000.00, 45000.00, 'Active', 1),

('Earthquake Victims — Relief & Rebuild',
 'A magnitude 6.8 earthquake struck the mountainous region last week, collapsing buildings and trapping dozens. Relief teams are on the ground but need additional funding for rescue equipment, field hospitals, and long-term rebuilding.',
 'https://images.unsplash.com/photo-1584445898183-d21165aa8b44?w=800&q=80',
 150000.00, 98500.00, 'Active', 0),

('Clean Water for Drought-Stricken Villages',
 'A prolonged drought has left over 12 villages without access to clean drinking water. Children and the elderly are most at risk. Donations will fund water purification units, tanker deliveries, and the drilling of two community boreholes.',
 'https://images.unsplash.com/photo-1559825481-12a05cc00344?w=800&q=80',
 30000.00, 30000.00, 'Completed', 0),

('Road Accident Mass Casualty Support',
 'A major highway accident involving two passenger buses has left 34 people critically injured and 8 fatalities. Families are struggling to cover hospital bills and funeral costs. This fund provides direct financial assistance to each affected family.',
 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&q=80',
 20000.00, 6500.00, 'Active', 0);

-- Sample donations
INSERT INTO `donations` (`campaign_id`, `donor_name`, `amount`, `message`) VALUES
(1, 'Sarah Johnson',  5000.00, 'Praying for the affected families. Stay strong!'),
(1, 'Anonymous',       500.00, NULL),
(1, 'David Chen',     2500.00, 'My family was affected by floods years ago. I know how hard it is.'),
(1, 'Maria Garcia',   1000.00, 'Sending love and support from Spain.'),
(1, 'James Wilson',   3000.00, 'Every little bit helps. God bless you all.'),
(2, 'Emily Brown',    1500.00, NULL),
(2, 'Robert Taylor',  2000.00, 'Stay safe everyone!'),
(2, 'Lisa Anderson',   750.00, 'Sharing this campaign with my whole network.'),
(3, 'Michael Lee',   10000.00, 'Matching this with a personal pledge.'),
(3, 'Jennifer White',  500.00, 'Thoughts and prayers with everyone affected.'),
(3, 'William Davis',  3000.00, NULL),
(3, 'Patricia Moore', 2000.00, 'Please use this for medical supplies first.'),
(4, 'Christopher Martin', 5000.00, 'Clean water is a basic human right.'),
(4, 'Linda Thompson', 2500.00, NULL),
(4, 'Mark Jackson',   3000.00, 'Glad to help complete this campaign!'),
(5, 'Patricia Harris', 1000.00, 'Wishing the families strength and healing.'),
(5, 'James Clark',     500.00, NULL),
(5, 'Jennifer Lewis',  750.00, 'Tragic accident. Glad I could help.'),
(1, 'Alex Murphy',    1200.00, 'Keep up the incredible work!'),
(2, 'Sophie Turner',   800.00, 'Donated on behalf of my company.');

-- Update collected amounts from sample donations
UPDATE `campaigns` SET `collected_amount` = (
    SELECT COALESCE(SUM(amount), 0) FROM `donations` WHERE `donations`.`campaign_id` = `campaigns`.`id`
);

-- Auto-complete fully funded campaigns
UPDATE `campaigns` SET `status` = 'Completed'
WHERE `collected_amount` >= `target_amount` AND `status` = 'Active';

-- ──────────────────────────────────
-- TABLE: admins
-- ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `admins` (
    `id`         INT(11)      NOT NULL AUTO_INCREMENT,
    `full_name`  VARCHAR(100) NOT NULL,
    `email`      VARCHAR(150) NOT NULL UNIQUE,
    `password`   VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

