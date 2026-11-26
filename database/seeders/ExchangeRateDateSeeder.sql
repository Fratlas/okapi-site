-- ============================================================
-- Données de test pour exchange_rate_dates
-- Exécutez ce fichier après la migration pour avoir des données de test
-- ============================================================

-- Supprimez d'abord les données récentes pour éviter les conflits
DELETE FROM `exchange_rate_dates` 
WHERE `date` BETWEEN '2026-03-01' AND '2026-04-30';

-- Insérez les données de test
INSERT INTO `exchange_rate_dates` 
(`date`, `currency`, `rate_to_cdf`, `source`, `notes`, `created_at`, `updated_at`) 
VALUES
-- Taux remarquables du mois de mars 2026
('2026-03-01', 'USD', 2700, 'Taux initial',  'Début du mois', NOW(), NOW()),
('2026-03-01', 'EUR', 2950, 'Taux initial',  'Début du mois', NOW(), NOW()),

-- Semaine du 3 au 7 mars
('2026-03-05', 'USD', 2710, 'BCE',  'Légère hausse', NOW(), NOW()),
('2026-03-05', 'EUR', 2960, 'BCE',  'Légère hausse', NOW(), NOW()),

-- Semaine du 10 au 14 mars (taux plus stables)
('2026-03-10', 'USD', 2715, 'BCE',  'Taux stable', NOW(), NOW()),
('2026-03-10', 'EUR', 2965, 'BCE',  'Taux stable', NOW(), NOW()),

-- Semaine du 17 au 21 mars (contrat spécial)
('2026-03-17', 'USD', 2650, 'Manuel',  'Taux spécial contrat client ABC', NOW(), NOW()),
('2026-03-17', 'EUR', 2900, 'Manuel',  'Taux spécial contrat client ABC', NOW(), NOW()),

-- Semaine du 24 au 28 mars
('2026-03-24', 'USD', 2730, 'BCE',  'Taux après accord commerciaux', NOW(), NOW()),
('2026-03-24', 'EUR', 2980, 'BCE',  'Taux après accord commerciaux', NOW(), NOW()),

-- Fin mars
('2026-03-30', 'USD', 2740, 'BCE',  'Fin du mois', NOW(), NOW()),
('2026-03-30', 'EUR', 2990, 'BCE',  'Fin du mois', NOW(), NOW()),

-- ============================================================
-- Taux d'avril 2026
-- ============================================================

-- Taux du 1er avril (après accord spécial)
('2026-04-01', 'USD', 2750, 'Manuel',  'Taux spécial négocié - Client XYZ', NOW(), NOW()),
('2026-04-01', 'EUR', 3010, 'Manuel',  'Taux spécial négocié - Client XYZ', NOW(), NOW()),

-- Taux du 2 avril (jour du test)
('2026-04-02', 'USD', 2760, 'API BCE',  'Taux du jour', NOW(), NOW()),
('2026-04-02', 'EUR', 3020, 'API BCE',  'Taux du jour', NOW(), NOW()),

-- Taux du 3 au 7 avril
('2026-04-06', 'USD', 2765, 'API BCE',  'Semaine normale', NOW(), NOW()),
('2026-04-06', 'EUR', 3025, 'API BCE',  'Semaine normale', NOW(), NOW()),

-- Taux du 10 avril (jour de variation)
('2026-04-10', 'USD', 2745, 'API BCE',  'Légère baisse', NOW(), NOW()),
('2026-04-10', 'EUR', 3005, 'API BCE',  'Légère baisse', NOW(), NOW()),

-- Taux du 15 avril (jour du test mensuel)
('2026-04-15', 'USD', 2770, 'API BCE',  'Taux stable', NOW(), NOW()),
('2026-04-15', 'EUR', 3030, 'API BCE',  'Taux stable', NOW(), NOW()),

-- Taux du 20 avril (contrat long terme)
('2026-04-20', 'USD', 2735, 'Manuel',  'Contrat long terme - 3 ans - Client ABC', NOW(), NOW()),
('2026-04-20', 'EUR', 2995, 'Manuel',  'Contrat long terme - 3 ans - Client ABC', NOW(), NOW()),

-- Taux fin avril
('2026-04-27', 'USD', 2780, 'API BCE',  'Fin du mois - tendance haussière', NOW(), NOW()),
('2026-04-27', 'EUR', 3040, 'API BCE',  'Fin du mois - tendance haussière', NOW(), NOW()),

-- ============================================================
-- Vérification des données
-- ============================================================
-- SELECT COUNT(*) as total_rates FROM exchange_rate_dates WHERE date BETWEEN '2026-03-01' AND '2026-04-30';
-- SELECT DISTINCT date FROM exchange_rate_dates ORDER BY date;
-- SELECT * FROM exchange_rate_dates WHERE currency = 'USD' ORDER BY date DESC LIMIT 10;
