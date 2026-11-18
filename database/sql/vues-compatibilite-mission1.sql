-- Vues de compatibilité pour l'application C# (mission 1), MySQL / MariaDB.
-- Elles exposent les noms de tables du cahier des charges de la mission 1 au-dessus des tables
-- du CRM web, SANS les modifier : les deux applications partagent les mêmes données.
-- À exécuter après les migrations Laravel (ou après schema-mysql.sql). Voir docs/SCHEMA-COMMUN.md.

-- customers = clients et prospects. Vue « simple » sur une seule table : MySQL autorise
-- SELECT, INSERT, UPDATE et DELETE au travers de la vue (les écritures vont dans clients).
CREATE OR REPLACE VIEW customers AS
SELECT id,
       user_id AS sales_rep_id,   -- commercial qui suit le client
       name,
       company,
       email,
       phone,
       address,
       status,                    -- 'prospect' ou 'client'
       created_at,
       updated_at
FROM clients;

-- invoice_lines = lignes de facturation (une ligne d'achat = un produit × une quantité).
-- Vue en lecture seule (colonnes calculées).
CREATE OR REPLACE VIEW invoice_lines AS
SELECT p.id,
       p.client_id AS customer_id,
       p.product_id,
       pr.sku,
       pr.name AS product_name,
       p.quantity,
       p.unit_price,
       ROUND(p.quantity * p.unit_price, 2) AS total,
       p.purchased_at
FROM purchases p
JOIN products pr ON pr.id = p.product_id;

-- Total facturé par client (tableau de bord des managers).
CREATE OR REPLACE VIEW customer_revenue AS
SELECT c.id AS customer_id,
       c.name,
       c.user_id AS sales_rep_id,
       COUNT(p.id) AS nb_lines,
       COALESCE(ROUND(SUM(p.quantity * p.unit_price), 2), 0) AS revenue
FROM clients c
LEFT JOIN purchases p ON p.client_id = c.id
GROUP BY c.id, c.name, c.user_id;

-- Les tables appointments et products portent déjà les noms attendus : pas de vue nécessaire.
