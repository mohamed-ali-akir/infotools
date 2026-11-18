-- Requêtes d'analyse du journal d'audit (table audit_logs)
-- Syntaxe MySQL / MariaDB. Version SQLite : requetes-audit.sql
-- Exécutées automatiquement par tests/Feature/AuditQueriesTest.php

-- 1) Rendez-vous modifiés plus de 2 fois dans la même semaine
SELECT row_id AS appointment_id,
       YEARWEEK(created_at, 3) AS semaine,
       COUNT(*) AS nb_modifications
FROM audit_logs
WHERE table_name = 'appointments' AND action = 'UPDATE'
GROUP BY row_id, semaine
HAVING COUNT(*) > 2
ORDER BY nb_modifications DESC;

-- 2) Nombre de suppressions par utilisateur (toutes tables critiques)
SELECT a.user_id,
       u.name AS utilisateur,
       COUNT(*) AS nb_suppressions
FROM audit_logs a
LEFT JOIN users u ON u.id = a.user_id
WHERE a.action = 'DELETE'
GROUP BY a.user_id, u.name
ORDER BY nb_suppressions DESC;

-- 3) Tentatives d'accès refusées par utilisateur (détection des tentatives d'IDOR)
SELECT a.user_id,
       u.name AS utilisateur,
       COUNT(*) AS nb_refus,
       MAX(a.created_at) AS derniere_tentative
FROM audit_logs a
LEFT JOIN users u ON u.id = a.user_id
WHERE a.action = 'ACCESS_DENIED'
GROUP BY a.user_id, u.name
ORDER BY nb_refus DESC;
