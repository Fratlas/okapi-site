-- =====================================================================
-- MIGRATION SQL : Créer la table exchange_rate_dates
-- =====================================================================
-- À exécuter dans MySQL directement
-- Date: 2 avril 2026
-- =====================================================================

CREATE TABLE IF NOT EXISTS `exchange_rate_dates` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `date` DATE NOT NULL,
    `currency` VARCHAR(5) NOT NULL,
    `rate_to_cdf` DECIMAL(18, 4) NOT NULL,
    `source` VARCHAR(255) NULL,
    `notes` LONGTEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    
    UNIQUE KEY `exchange_rate_dates_date_currency_unique` (`date`, `currency`),
    KEY `exchange_rate_dates_date_index` (`date`),
    KEY `exchange_rate_dates_currency_index` (`currency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Vérification : Affiche la structure de la table
-- =====================================================================
-- DESCRIBE exchange_rate_dates;
-- SELECT * FROM exchange_rate_dates LIMIT 1;
