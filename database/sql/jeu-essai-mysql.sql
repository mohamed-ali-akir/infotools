-- Jeu d'essai du CRM InfoTools (1 responsable, 3 commerciaux, clients, RDV, achats, audit)
-- Généré par : php artisan migrate:fresh --seed (DatabaseSeeder). Dates relatives à la date de génération.
-- À importer APRÈS schema-mysql.sql

/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `username`, `role`) VALUES (1,'Claire Leroy','claire.leroy@corp.local','2026-11-18 16:36:29','$2y$12$pZcuOuNheDqDGCeiKwCH3u.hM9k4cLYSnpaLuUH3VzD9syNeF.dEu','i83qPUhn9s','2026-11-18 16:36:29','2026-11-18 16:36:29','claire.leroy','responsable'),
(2,'Alice Martin','alice.martin@corp.local','2026-11-18 16:36:29','$2y$12$pZcuOuNheDqDGCeiKwCH3u.hM9k4cLYSnpaLuUH3VzD9syNeF.dEu','UENkk0F2i1','2026-11-18 16:36:29','2026-11-18 16:36:29','alice.martin','commercial'),
(3,'Bob Durand','bob.durand@corp.local','2026-11-18 16:36:29','$2y$12$pZcuOuNheDqDGCeiKwCH3u.hM9k4cLYSnpaLuUH3VzD9syNeF.dEu','52QjVRXgZR','2026-11-18 16:36:29','2026-11-18 16:36:29','bob.durand','commercial'),
(4,'David Moreau','david.moreau@corp.local','2026-11-18 16:36:29','$2y$12$pZcuOuNheDqDGCeiKwCH3u.hM9k4cLYSnpaLuUH3VzD9syNeF.dEu','wktvIu5GOT','2026-11-18 16:36:29','2026-11-18 16:36:29','david.moreau','commercial');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` (`id`, `user_id`, `name`, `email`, `phone`, `company`, `address`, `status`, `created_at`, `updated_at`) VALUES (1,2,'Brigitte Daniel','wlecoq@example.net','0612345678','Lucas SAS','6, place Denis Tanguy','prospect','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(2,2,'Margaud Devaux','ypoirier@example.com','0612345678','Pereira','94, avenue de Andre','prospect','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(3,2,'Juliette Vallet','claudine.carlier@example.net','0612345678','Fernandez et Fils','8, place de Neveu','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(4,2,'Alice Couturier','marc.mathieu@example.com','0612345678','Girard Buisson SA','80, rue Grondin','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(5,2,'Joseph Imbert','ncourtois@example.com','0612345678','Chretien S.A.S.','9, rue de Gay','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(7,3,'Claudine Blot','odumont@example.org','0612345678','Gallet','14, avenue Véronique Pons','prospect','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(8,3,'Paulette Lagarde','uthomas@example.org','0612345678','Chretien','rue David Collin','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(9,3,'Suzanne Buisson','ilemaitre@example.org','0612345678','Gay SARL','93, rue Adèle Gregoire','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(10,3,'Margaret du Gonzalez','bertrand.brunel@example.com','0612345678','Merle SA','637, chemin Pages','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(11,4,'Luce Marty','henri.blot@example.org','0612345678','Renaud S.A.S.','966, place Thierry Normand','prospect','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(12,4,'Michel Verdier','jerome.francois@example.org','0612345678','Dubois Bertrand S.A.S.','881, rue Agnès Fischer','prospect','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(13,4,'Julie Bailly','peron.thierry@example.net','0612345678','Leduc','avenue Léon Brun','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(14,4,'Madeleine Pottier','benoit.dasilva@example.com','0612345678','Nguyen','12, place Jourdan','client','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(15,4,'Gabriel Delaunay','rgaudin@example.com','0612345678','Baudry','603, rue Louis','client','2026-11-18 16:36:29','2026-11-18 16:36:29');
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` (`id`, `name`, `sku`, `description`, `price`, `stock`, `created_at`, `updated_at`) VALUES (1,'InfoTools CRM Pro','IT-CRM-PRO','Licence annuelle du CRM, par utilisateur',390.00,500,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(2,'InfoTools Facturation','IT-FACT','Module de facturation et devis, licence annuelle',240.00,500,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(3,'InfoTools Stock','IT-STOCK','Gestion des stocks multi-entrepôts, licence annuelle',290.00,500,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(4,'InfoTools Mobile','IT-MOBILE','Application mobile commerciaux, par appareil',90.00,1000,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(5,'Serveur tour PME','SRV-TOUR-1','Serveur 8 cœurs, 32 Go RAM, 2 × 1 To RAID 1',2150.00,12,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(6,'NAS 4 baies','NAS-4B','Stockage réseau pour sauvegardes, 4 × 4 To',980.00,20,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(7,'Switch 24 ports PoE','SW-24P','Switch administrable gigabit, 24 ports PoE+',420.00,35,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(8,'Installation sur site','PREST-INST','Journée d\'installation et de paramétrage par un technicien',650.00,100,'2026-11-18 16:36:29','2026-11-18 16:36:29');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `purchases` WRITE;
/*!40000 ALTER TABLE `purchases` DISABLE KEYS */;
INSERT INTO `purchases` (`id`, `client_id`, `product_id`, `quantity`, `unit_price`, `purchased_at`, `created_at`, `updated_at`) VALUES (1,3,1,7,390.00,'2026-09-15 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(2,3,2,2,240.00,'2026-11-01 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(3,3,4,1,90.00,'2026-07-03 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(4,4,1,9,390.00,'2026-05-16 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(5,4,3,10,290.00,'2026-07-30 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(6,4,4,6,90.00,'2026-11-16 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(7,5,1,7,390.00,'2026-06-20 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(8,5,4,6,90.00,'2026-07-23 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(9,5,5,7,2150.00,'2026-06-03 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(10,8,5,2,2150.00,'2026-10-14 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(11,8,6,7,980.00,'2026-09-24 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(12,8,7,10,420.00,'2026-08-04 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(13,9,1,5,390.00,'2026-06-01 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(14,9,6,6,980.00,'2026-09-21 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(15,9,7,2,420.00,'2026-07-25 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(16,10,1,4,390.00,'2026-10-28 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(17,10,4,4,90.00,'2026-08-11 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(18,10,6,10,980.00,'2026-11-07 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(19,13,1,7,390.00,'2026-06-26 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(20,13,7,3,420.00,'2026-09-17 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(21,13,8,4,650.00,'2026-08-21 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(22,14,3,6,290.00,'2026-06-08 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(23,14,5,7,2150.00,'2026-05-05 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(24,14,7,1,420.00,'2026-11-05 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(25,15,4,7,90.00,'2026-09-28 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(26,15,5,4,2150.00,'2026-06-16 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29'),
(27,15,6,5,980.00,'2026-09-28 16:36:29','2026-11-18 16:36:29','2026-11-18 16:36:29');
/*!40000 ALTER TABLE `purchases` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` (`id`, `user_id`, `client_id`, `starts_at`, `subject`, `notes`, `created_at`, `updated_at`) VALUES (1,2,1,'2026-12-06 18:15:00','Découverte des besoins',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(2,2,2,'2026-12-18 14:30:00','Découverte des besoins',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(3,2,3,'2026-09-26 15:00:00','Présentation du devis',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(4,2,3,'2026-11-24 10:00:00','Présentation du devis',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(5,2,4,'2026-09-25 16:30:00','Démonstration InfoTools CRM',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(6,2,4,'2026-12-12 17:30:00','Renouvellement des licences',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(7,2,5,'2026-10-08 17:00:00','Démonstration InfoTools CRM',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(8,2,5,'2026-11-25 16:30:00','Point de suivi trimestriel',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(10,3,7,'2026-12-01 09:30:00','Découverte des besoins',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(11,3,8,'2026-10-25 10:30:00','Démonstration InfoTools CRM',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(12,3,8,'2026-12-16 11:00:00','Point de suivi trimestriel',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(13,3,9,'2026-10-10 13:30:00','Démonstration InfoTools CRM',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(14,3,9,'2026-11-27 10:00:00','Formation des utilisateurs',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(15,3,10,'2026-10-02 16:00:00','Démonstration InfoTools CRM',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(16,3,10,'2026-11-22 11:00:00','Formation des utilisateurs',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(17,4,11,'2026-12-03 16:30:00','Découverte des besoins',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(18,4,12,'2026-11-23 10:30:00','Découverte des besoins',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(19,4,13,'2026-09-21 14:00:00','Présentation du devis',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(20,4,13,'2026-12-18 16:00:00','Point de suivi trimestriel',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(21,4,14,'2026-10-31 16:30:00','Présentation du devis',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(22,4,14,'2026-12-16 09:30:00','Point de suivi trimestriel',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(23,4,15,'2026-10-18 12:00:00','Présentation du devis',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29'),
(24,4,15,'2026-12-17 15:00:00','Formation des utilisateurs',NULL,'2026-11-18 16:36:29','2026-11-18 16:36:29');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` (`id`, `user_id`, `table_name`, `row_id`, `action`, `changed`, `ip`, `created_at`) VALUES (1,NULL,'products',1,'INSERT','{\"after\":{\"name\":\"InfoTools CRM Pro\",\"sku\":\"IT-CRM-PRO\",\"description\":\"Licence annuelle du CRM, par utilisateur\",\"price\":390,\"stock\":500,\"id\":1}}','127.0.0.1','2026-11-18 16:36:29'),
(2,NULL,'products',2,'INSERT','{\"after\":{\"name\":\"InfoTools Facturation\",\"sku\":\"IT-FACT\",\"description\":\"Module de facturation et devis, licence annuelle\",\"price\":240,\"stock\":500,\"id\":2}}','127.0.0.1','2026-11-18 16:36:29'),
(3,NULL,'products',3,'INSERT','{\"after\":{\"name\":\"InfoTools Stock\",\"sku\":\"IT-STOCK\",\"description\":\"Gestion des stocks multi-entrep\\u00f4ts, licence annuelle\",\"price\":290,\"stock\":500,\"id\":3}}','127.0.0.1','2026-11-18 16:36:29'),
(4,NULL,'products',4,'INSERT','{\"after\":{\"name\":\"InfoTools Mobile\",\"sku\":\"IT-MOBILE\",\"description\":\"Application mobile commerciaux, par appareil\",\"price\":90,\"stock\":1000,\"id\":4}}','127.0.0.1','2026-11-18 16:36:29'),
(5,NULL,'products',5,'INSERT','{\"after\":{\"name\":\"Serveur tour PME\",\"sku\":\"SRV-TOUR-1\",\"description\":\"Serveur 8 c\\u0153urs, 32 Go RAM, 2 \\u00d7 1 To RAID 1\",\"price\":2150,\"stock\":12,\"id\":5}}','127.0.0.1','2026-11-18 16:36:29'),
(6,NULL,'products',6,'INSERT','{\"after\":{\"name\":\"NAS 4 baies\",\"sku\":\"NAS-4B\",\"description\":\"Stockage r\\u00e9seau pour sauvegardes, 4 \\u00d7 4 To\",\"price\":980,\"stock\":20,\"id\":6}}','127.0.0.1','2026-11-18 16:36:29'),
(7,NULL,'products',7,'INSERT','{\"after\":{\"name\":\"Switch 24 ports PoE\",\"sku\":\"SW-24P\",\"description\":\"Switch administrable gigabit, 24 ports PoE+\",\"price\":420,\"stock\":35,\"id\":7}}','127.0.0.1','2026-11-18 16:36:29'),
(8,NULL,'products',8,'INSERT','{\"after\":{\"name\":\"Installation sur site\",\"sku\":\"PREST-INST\",\"description\":\"Journ\\u00e9e d\'installation et de param\\u00e9trage par un technicien\",\"price\":650,\"stock\":100,\"id\":8}}','127.0.0.1','2026-11-18 16:36:29'),
(9,NULL,'clients',1,'INSERT','{\"after\":{\"status\":\"prospect\",\"user_id\":2,\"name\":\"Brigitte Daniel\",\"email\":\"wlecoq@example.net\",\"phone\":\"0612345678\",\"company\":\"Lucas SAS\",\"address\":\"6, place Denis Tanguy\",\"id\":1}}','127.0.0.1','2026-11-18 16:36:29'),
(10,NULL,'clients',2,'INSERT','{\"after\":{\"status\":\"prospect\",\"user_id\":2,\"name\":\"Margaud Devaux\",\"email\":\"ypoirier@example.com\",\"phone\":\"0612345678\",\"company\":\"Pereira\",\"address\":\"94, avenue de Andre\",\"id\":2}}','127.0.0.1','2026-11-18 16:36:29'),
(11,NULL,'appointments',1,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":1,\"starts_at\":\"2026-12-06 10:00:00\",\"subject\":\"D\\u00e9couverte des besoins\",\"notes\":null,\"id\":1}}','127.0.0.1','2026-11-18 16:36:29'),
(12,NULL,'appointments',2,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":2,\"starts_at\":\"2026-12-18 14:30:00\",\"subject\":\"D\\u00e9couverte des besoins\",\"notes\":null,\"id\":2}}','127.0.0.1','2026-11-18 16:36:29'),
(13,NULL,'clients',3,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":2,\"name\":\"Juliette Vallet\",\"email\":\"claudine.carlier@example.net\",\"phone\":\"0612345678\",\"company\":\"Fernandez et Fils\",\"address\":\"8, place de Neveu\",\"id\":3}}','127.0.0.1','2026-11-18 16:36:29'),
(14,NULL,'clients',4,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":2,\"name\":\"Alice Couturier\",\"email\":\"marc.mathieu@example.com\",\"phone\":\"0612345678\",\"company\":\"Girard Buisson SA\",\"address\":\"80, rue Grondin\",\"id\":4}}','127.0.0.1','2026-11-18 16:36:29'),
(15,NULL,'clients',5,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":2,\"name\":\"Joseph Imbert\",\"email\":\"ncourtois@example.com\",\"phone\":\"0612345678\",\"company\":\"Chretien S.A.S.\",\"address\":\"9, rue de Gay\",\"id\":5}}','127.0.0.1','2026-11-18 16:36:29'),
(16,NULL,'appointments',3,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":3,\"starts_at\":\"2026-09-26 15:00:00\",\"subject\":\"Pr\\u00e9sentation du devis\",\"notes\":null,\"id\":3}}','127.0.0.1','2026-11-18 16:36:29'),
(17,NULL,'appointments',4,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":3,\"starts_at\":\"2026-11-24 10:00:00\",\"subject\":\"Pr\\u00e9sentation du devis\",\"notes\":null,\"id\":4}}','127.0.0.1','2026-11-18 16:36:29'),
(18,NULL,'purchases',1,'INSERT','{\"after\":{\"client_id\":3,\"product_id\":1,\"quantity\":7,\"unit_price\":\"390.00\",\"purchased_at\":\"2026-09-15 16:36:29\",\"id\":1}}','127.0.0.1','2026-11-18 16:36:29'),
(19,NULL,'purchases',2,'INSERT','{\"after\":{\"client_id\":3,\"product_id\":2,\"quantity\":2,\"unit_price\":\"240.00\",\"purchased_at\":\"2026-11-01 16:36:29\",\"id\":2}}','127.0.0.1','2026-11-18 16:36:29'),
(20,NULL,'purchases',3,'INSERT','{\"after\":{\"client_id\":3,\"product_id\":4,\"quantity\":1,\"unit_price\":\"90.00\",\"purchased_at\":\"2026-07-03 16:36:29\",\"id\":3}}','127.0.0.1','2026-11-18 16:36:29'),
(21,NULL,'appointments',5,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":4,\"starts_at\":\"2026-09-25 16:30:00\",\"subject\":\"D\\u00e9monstration InfoTools CRM\",\"notes\":null,\"id\":5}}','127.0.0.1','2026-11-18 16:36:29'),
(22,NULL,'appointments',6,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":4,\"starts_at\":\"2026-12-12 17:30:00\",\"subject\":\"Renouvellement des licences\",\"notes\":null,\"id\":6}}','127.0.0.1','2026-11-18 16:36:29'),
(23,NULL,'purchases',4,'INSERT','{\"after\":{\"client_id\":4,\"product_id\":1,\"quantity\":9,\"unit_price\":\"390.00\",\"purchased_at\":\"2026-05-16 16:36:29\",\"id\":4}}','127.0.0.1','2026-11-18 16:36:29'),
(24,NULL,'purchases',5,'INSERT','{\"after\":{\"client_id\":4,\"product_id\":3,\"quantity\":10,\"unit_price\":\"290.00\",\"purchased_at\":\"2026-07-30 16:36:29\",\"id\":5}}','127.0.0.1','2026-11-18 16:36:29'),
(25,NULL,'purchases',6,'INSERT','{\"after\":{\"client_id\":4,\"product_id\":4,\"quantity\":6,\"unit_price\":\"90.00\",\"purchased_at\":\"2026-11-16 16:36:29\",\"id\":6}}','127.0.0.1','2026-11-18 16:36:29'),
(26,NULL,'appointments',7,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":5,\"starts_at\":\"2026-10-08 17:00:00\",\"subject\":\"D\\u00e9monstration InfoTools CRM\",\"notes\":null,\"id\":7}}','127.0.0.1','2026-11-18 16:36:29'),
(27,NULL,'appointments',8,'INSERT','{\"after\":{\"user_id\":2,\"client_id\":5,\"starts_at\":\"2026-11-25 16:30:00\",\"subject\":\"Point de suivi trimestriel\",\"notes\":null,\"id\":8}}','127.0.0.1','2026-11-18 16:36:29'),
(28,NULL,'purchases',7,'INSERT','{\"after\":{\"client_id\":5,\"product_id\":1,\"quantity\":7,\"unit_price\":\"390.00\",\"purchased_at\":\"2026-06-20 16:36:29\",\"id\":7}}','127.0.0.1','2026-11-18 16:36:29'),
(29,NULL,'purchases',8,'INSERT','{\"after\":{\"client_id\":5,\"product_id\":4,\"quantity\":6,\"unit_price\":\"90.00\",\"purchased_at\":\"2026-07-23 16:36:29\",\"id\":8}}','127.0.0.1','2026-11-18 16:36:29'),
(30,NULL,'purchases',9,'INSERT','{\"after\":{\"client_id\":5,\"product_id\":5,\"quantity\":7,\"unit_price\":\"2150.00\",\"purchased_at\":\"2026-06-03 16:36:29\",\"id\":9}}','127.0.0.1','2026-11-18 16:36:29'),
(31,NULL,'clients',6,'INSERT','{\"after\":{\"status\":\"prospect\",\"user_id\":3,\"name\":\"Claudine de Weber\",\"email\":\"baudry.andre@example.net\",\"phone\":\"0612345678\",\"company\":\"Buisson\",\"address\":\"699, rue Leger\",\"id\":6}}','127.0.0.1','2026-11-18 16:36:29'),
(32,NULL,'clients',7,'INSERT','{\"after\":{\"status\":\"prospect\",\"user_id\":3,\"name\":\"Claudine Blot\",\"email\":\"odumont@example.org\",\"phone\":\"0612345678\",\"company\":\"Gallet\",\"address\":\"14, avenue V\\u00e9ronique Pons\",\"id\":7}}','127.0.0.1','2026-11-18 16:36:29'),
(33,NULL,'appointments',9,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":6,\"starts_at\":\"2026-12-09 10:30:00\",\"subject\":\"D\\u00e9couverte des besoins\",\"notes\":null,\"id\":9}}','127.0.0.1','2026-11-18 16:36:29'),
(34,NULL,'appointments',10,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":7,\"starts_at\":\"2026-12-01 09:30:00\",\"subject\":\"D\\u00e9couverte des besoins\",\"notes\":null,\"id\":10}}','127.0.0.1','2026-11-18 16:36:29'),
(35,NULL,'clients',8,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":3,\"name\":\"Paulette Lagarde\",\"email\":\"uthomas@example.org\",\"phone\":\"0612345678\",\"company\":\"Chretien\",\"address\":\"rue David Collin\",\"id\":8}}','127.0.0.1','2026-11-18 16:36:29'),
(36,NULL,'clients',9,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":3,\"name\":\"Suzanne Buisson\",\"email\":\"ilemaitre@example.org\",\"phone\":\"0612345678\",\"company\":\"Gay SARL\",\"address\":\"93, rue Ad\\u00e8le Gregoire\",\"id\":9}}','127.0.0.1','2026-11-18 16:36:29'),
(37,NULL,'clients',10,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":3,\"name\":\"Margaret du Gonzalez\",\"email\":\"bertrand.brunel@example.com\",\"phone\":\"0612345678\",\"company\":\"Merle SA\",\"address\":\"637, chemin Pages\",\"id\":10}}','127.0.0.1','2026-11-18 16:36:29'),
(38,NULL,'appointments',11,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":8,\"starts_at\":\"2026-10-25 10:30:00\",\"subject\":\"D\\u00e9monstration InfoTools CRM\",\"notes\":null,\"id\":11}}','127.0.0.1','2026-11-18 16:36:29'),
(39,NULL,'appointments',12,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":8,\"starts_at\":\"2026-12-16 11:00:00\",\"subject\":\"Point de suivi trimestriel\",\"notes\":null,\"id\":12}}','127.0.0.1','2026-11-18 16:36:29'),
(40,NULL,'purchases',10,'INSERT','{\"after\":{\"client_id\":8,\"product_id\":5,\"quantity\":2,\"unit_price\":\"2150.00\",\"purchased_at\":\"2026-10-14 16:36:29\",\"id\":10}}','127.0.0.1','2026-11-18 16:36:29'),
(41,NULL,'purchases',11,'INSERT','{\"after\":{\"client_id\":8,\"product_id\":6,\"quantity\":7,\"unit_price\":\"980.00\",\"purchased_at\":\"2026-09-24 16:36:29\",\"id\":11}}','127.0.0.1','2026-11-18 16:36:29'),
(42,NULL,'purchases',12,'INSERT','{\"after\":{\"client_id\":8,\"product_id\":7,\"quantity\":10,\"unit_price\":\"420.00\",\"purchased_at\":\"2026-08-04 16:36:29\",\"id\":12}}','127.0.0.1','2026-11-18 16:36:29'),
(43,NULL,'appointments',13,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":9,\"starts_at\":\"2026-10-10 13:30:00\",\"subject\":\"D\\u00e9monstration InfoTools CRM\",\"notes\":null,\"id\":13}}','127.0.0.1','2026-11-18 16:36:29'),
(44,NULL,'appointments',14,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":9,\"starts_at\":\"2026-11-27 10:00:00\",\"subject\":\"Formation des utilisateurs\",\"notes\":null,\"id\":14}}','127.0.0.1','2026-11-18 16:36:29'),
(45,NULL,'purchases',13,'INSERT','{\"after\":{\"client_id\":9,\"product_id\":1,\"quantity\":5,\"unit_price\":\"390.00\",\"purchased_at\":\"2026-06-01 16:36:29\",\"id\":13}}','127.0.0.1','2026-11-18 16:36:29'),
(46,NULL,'purchases',14,'INSERT','{\"after\":{\"client_id\":9,\"product_id\":6,\"quantity\":6,\"unit_price\":\"980.00\",\"purchased_at\":\"2026-09-21 16:36:29\",\"id\":14}}','127.0.0.1','2026-11-18 16:36:29'),
(47,NULL,'purchases',15,'INSERT','{\"after\":{\"client_id\":9,\"product_id\":7,\"quantity\":2,\"unit_price\":\"420.00\",\"purchased_at\":\"2026-07-25 16:36:29\",\"id\":15}}','127.0.0.1','2026-11-18 16:36:29'),
(48,NULL,'appointments',15,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":10,\"starts_at\":\"2026-10-02 16:00:00\",\"subject\":\"D\\u00e9monstration InfoTools CRM\",\"notes\":null,\"id\":15}}','127.0.0.1','2026-11-18 16:36:29'),
(49,NULL,'appointments',16,'INSERT','{\"after\":{\"user_id\":3,\"client_id\":10,\"starts_at\":\"2026-11-22 11:00:00\",\"subject\":\"Formation des utilisateurs\",\"notes\":null,\"id\":16}}','127.0.0.1','2026-11-18 16:36:29'),
(50,NULL,'purchases',16,'INSERT','{\"after\":{\"client_id\":10,\"product_id\":1,\"quantity\":4,\"unit_price\":\"390.00\",\"purchased_at\":\"2026-10-28 16:36:29\",\"id\":16}}','127.0.0.1','2026-11-18 16:36:29'),
(51,NULL,'purchases',17,'INSERT','{\"after\":{\"client_id\":10,\"product_id\":4,\"quantity\":4,\"unit_price\":\"90.00\",\"purchased_at\":\"2026-08-11 16:36:29\",\"id\":17}}','127.0.0.1','2026-11-18 16:36:29'),
(52,NULL,'purchases',18,'INSERT','{\"after\":{\"client_id\":10,\"product_id\":6,\"quantity\":10,\"unit_price\":\"980.00\",\"purchased_at\":\"2026-11-07 16:36:29\",\"id\":18}}','127.0.0.1','2026-11-18 16:36:29'),
(53,NULL,'clients',11,'INSERT','{\"after\":{\"status\":\"prospect\",\"user_id\":4,\"name\":\"Luce Marty\",\"email\":\"henri.blot@example.org\",\"phone\":\"0612345678\",\"company\":\"Renaud S.A.S.\",\"address\":\"966, place Thierry Normand\",\"id\":11}}','127.0.0.1','2026-11-18 16:36:29'),
(54,NULL,'clients',12,'INSERT','{\"after\":{\"status\":\"prospect\",\"user_id\":4,\"name\":\"Michel Verdier\",\"email\":\"jerome.francois@example.org\",\"phone\":\"0612345678\",\"company\":\"Dubois Bertrand S.A.S.\",\"address\":\"881, rue Agn\\u00e8s Fischer\",\"id\":12}}','127.0.0.1','2026-11-18 16:36:29'),
(55,NULL,'appointments',17,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":11,\"starts_at\":\"2026-12-03 16:30:00\",\"subject\":\"D\\u00e9couverte des besoins\",\"notes\":null,\"id\":17}}','127.0.0.1','2026-11-18 16:36:29'),
(56,NULL,'appointments',18,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":12,\"starts_at\":\"2026-11-23 10:30:00\",\"subject\":\"D\\u00e9couverte des besoins\",\"notes\":null,\"id\":18}}','127.0.0.1','2026-11-18 16:36:29'),
(57,NULL,'clients',13,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":4,\"name\":\"Julie Bailly\",\"email\":\"peron.thierry@example.net\",\"phone\":\"0612345678\",\"company\":\"Leduc\",\"address\":\"avenue L\\u00e9on Brun\",\"id\":13}}','127.0.0.1','2026-11-18 16:36:29'),
(58,NULL,'clients',14,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":4,\"name\":\"Madeleine Pottier\",\"email\":\"benoit.dasilva@example.com\",\"phone\":\"0612345678\",\"company\":\"Nguyen\",\"address\":\"12, place Jourdan\",\"id\":14}}','127.0.0.1','2026-11-18 16:36:29'),
(59,NULL,'clients',15,'INSERT','{\"after\":{\"status\":\"client\",\"user_id\":4,\"name\":\"Gabriel Delaunay\",\"email\":\"rgaudin@example.com\",\"phone\":\"0612345678\",\"company\":\"Baudry\",\"address\":\"603, rue Louis\",\"id\":15}}','127.0.0.1','2026-11-18 16:36:29'),
(60,NULL,'appointments',19,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":13,\"starts_at\":\"2026-09-21 14:00:00\",\"subject\":\"Pr\\u00e9sentation du devis\",\"notes\":null,\"id\":19}}','127.0.0.1','2026-11-18 16:36:29'),
(61,NULL,'appointments',20,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":13,\"starts_at\":\"2026-12-18 16:00:00\",\"subject\":\"Point de suivi trimestriel\",\"notes\":null,\"id\":20}}','127.0.0.1','2026-11-18 16:36:29'),
(62,NULL,'purchases',19,'INSERT','{\"after\":{\"client_id\":13,\"product_id\":1,\"quantity\":7,\"unit_price\":\"390.00\",\"purchased_at\":\"2026-06-26 16:36:29\",\"id\":19}}','127.0.0.1','2026-11-18 16:36:29'),
(63,NULL,'purchases',20,'INSERT','{\"after\":{\"client_id\":13,\"product_id\":7,\"quantity\":3,\"unit_price\":\"420.00\",\"purchased_at\":\"2026-09-17 16:36:29\",\"id\":20}}','127.0.0.1','2026-11-18 16:36:29'),
(64,NULL,'purchases',21,'INSERT','{\"after\":{\"client_id\":13,\"product_id\":8,\"quantity\":4,\"unit_price\":\"650.00\",\"purchased_at\":\"2026-08-21 16:36:29\",\"id\":21}}','127.0.0.1','2026-11-18 16:36:29'),
(65,NULL,'appointments',21,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":14,\"starts_at\":\"2026-10-31 16:30:00\",\"subject\":\"Pr\\u00e9sentation du devis\",\"notes\":null,\"id\":21}}','127.0.0.1','2026-11-18 16:36:29'),
(66,NULL,'appointments',22,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":14,\"starts_at\":\"2026-12-16 09:30:00\",\"subject\":\"Point de suivi trimestriel\",\"notes\":null,\"id\":22}}','127.0.0.1','2026-11-18 16:36:29'),
(67,NULL,'purchases',22,'INSERT','{\"after\":{\"client_id\":14,\"product_id\":3,\"quantity\":6,\"unit_price\":\"290.00\",\"purchased_at\":\"2026-06-08 16:36:29\",\"id\":22}}','127.0.0.1','2026-11-18 16:36:29'),
(68,NULL,'purchases',23,'INSERT','{\"after\":{\"client_id\":14,\"product_id\":5,\"quantity\":7,\"unit_price\":\"2150.00\",\"purchased_at\":\"2026-05-05 16:36:29\",\"id\":23}}','127.0.0.1','2026-11-18 16:36:29'),
(69,NULL,'purchases',24,'INSERT','{\"after\":{\"client_id\":14,\"product_id\":7,\"quantity\":1,\"unit_price\":\"420.00\",\"purchased_at\":\"2026-11-05 16:36:29\",\"id\":24}}','127.0.0.1','2026-11-18 16:36:29'),
(70,NULL,'appointments',23,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":15,\"starts_at\":\"2026-10-18 12:00:00\",\"subject\":\"Pr\\u00e9sentation du devis\",\"notes\":null,\"id\":23}}','127.0.0.1','2026-11-18 16:36:29'),
(71,NULL,'appointments',24,'INSERT','{\"after\":{\"user_id\":4,\"client_id\":15,\"starts_at\":\"2026-12-17 15:00:00\",\"subject\":\"Formation des utilisateurs\",\"notes\":null,\"id\":24}}','127.0.0.1','2026-11-18 16:36:29'),
(72,NULL,'purchases',25,'INSERT','{\"after\":{\"client_id\":15,\"product_id\":4,\"quantity\":7,\"unit_price\":\"90.00\",\"purchased_at\":\"2026-09-28 16:36:29\",\"id\":25}}','127.0.0.1','2026-11-18 16:36:29'),
(73,NULL,'purchases',26,'INSERT','{\"after\":{\"client_id\":15,\"product_id\":5,\"quantity\":4,\"unit_price\":\"2150.00\",\"purchased_at\":\"2026-06-16 16:36:29\",\"id\":26}}','127.0.0.1','2026-11-18 16:36:29'),
(74,NULL,'purchases',27,'INSERT','{\"after\":{\"client_id\":15,\"product_id\":6,\"quantity\":5,\"unit_price\":\"980.00\",\"purchased_at\":\"2026-09-28 16:36:29\",\"id\":27}}','127.0.0.1','2026-11-18 16:36:29'),
(75,2,'appointments',1,'UPDATE','{\"before\":{\"starts_at\":\"2026-12-06 10:00:00\"},\"after\":{\"starts_at\":\"2026-12-06 08:15:00\"}}','127.0.0.1','2026-11-18 16:36:29'),
(76,2,'appointments',1,'UPDATE','{\"before\":{\"starts_at\":\"2026-12-06 08:15:00\"},\"after\":{\"starts_at\":\"2026-12-06 12:45:00\"}}','127.0.0.1','2026-11-18 16:36:29'),
(77,2,'appointments',1,'UPDATE','{\"before\":{\"starts_at\":\"2026-12-06 12:45:00\"},\"after\":{\"starts_at\":\"2026-12-06 18:15:00\"}}','127.0.0.1','2026-11-18 16:36:29'),
(78,3,'appointments',9,'DELETE','{\"before\":{\"id\":9,\"user_id\":3,\"client_id\":6,\"starts_at\":\"2026-12-09 10:30:00\",\"subject\":\"D\\u00e9couverte des besoins\",\"notes\":null}}','127.0.0.1','2026-11-18 16:36:30'),
(79,3,'clients',6,'DELETE','{\"before\":{\"id\":6,\"user_id\":3,\"name\":\"Claudine de Weber\",\"email\":\"baudry.andre@example.net\",\"phone\":\"0612345678\",\"company\":\"Buisson\",\"address\":\"699, rue Leger\",\"status\":\"prospect\"}}','127.0.0.1','2026-11-18 16:36:30');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

