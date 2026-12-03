-- =====================================================================
--  BASE UNIQUE : agriculture  (fusion de agriculture.sql + database.sql)
--  Rejouable : CREATE ... IF NOT EXISTS + INSERT IGNORE (aucune donnée écrasée)
--  Si ton application se connecte à `gestion_projet`, remplace le nom
--  de la base aux deux premières lignes ci-dessous.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `agriculture`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE `agriculture`;

SET NAMES utf8mb4;
SET time_zone = "+00:00";

-- ---------------------------------------------------------------------
--  1. COMPTES / SÉCURITÉ
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `utilisateur` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(50) NOT NULL,
  `prenom` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `type_user` ENUM('consommateur','producteur') NOT NULL DEFAULT 'consommateur',
  `statut` ENUM('actif','bloque') NOT NULL DEFAULT 'actif',
  `photo` VARCHAR(255) NULL DEFAULT NULL,
  `langue` VARCHAR(10) NOT NULL DEFAULT 'fr',
  `notification_email` TINYINT(1) NOT NULL DEFAULT 1,
  `notification_site` TINYINT(1) NOT NULL DEFAULT 1,
  `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `tentatives_connexion` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(100) NOT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `succes` TINYINT(1) NOT NULL DEFAULT 0,
  `tentee_le` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_ip_date` (`email`, `ip`, `tentee_le`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(100) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_token` (`token_hash`),
  KEY `idx_email` (`email`),
  KEY `idx_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `visages` (
  `utilisateur_id` INT(11) NOT NULL,
  `descripteur` JSON NOT NULL,
  `cree_le` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`utilisateur_id`),
  CONSTRAINT `visages_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
--  2. FERMES & PRODUITS DES FERMES
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `fermes` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `emplacement` VARCHAR(150) NOT NULL,
  `aire` DECIMAL(8,2) NOT NULL,
  `type_agriculture` VARCHAR(50) NOT NULL,
  `description` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `produits` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `categorie` VARCHAR(50) NOT NULL,
  `prix` DECIMAL(8,2) NOT NULL,
  `quantite_stock` INT(11) NOT NULL DEFAULT 0,
  `unite` VARCHAR(20) NOT NULL,
  `date_recolte` DATE DEFAULT NULL,
  `ferme_id` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ferme_id` (`ferme_id`),
  CONSTRAINT `produits_ibfk_1` FOREIGN KEY (`ferme_id`) REFERENCES `fermes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
--  3. BOUTIQUE (catalogue + commandes)
--     NB : `produit` (boutique, stock décimal) est distinct de `produits` (fermes)
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `produit` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) DEFAULT NULL,
  `prix` DECIMAL(8,2) DEFAULT NULL,
  `quantite_stock` DECIMAL(8,3) NOT NULL DEFAULT 0.000,
  `categorie` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `commande` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `prenom` VARCHAR(100) DEFAULT NULL,
  `nom_client` VARCHAR(100) DEFAULT NULL,
  `telephone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `adresse` VARCHAR(255) DEFAULT NULL,
  `mode` VARCHAR(20) DEFAULT 'livraison',
  `frais` DECIMAL(8,3) DEFAULT 0.000,
  `note` VARCHAR(255) DEFAULT NULL,
  `total` DECIMAL(10,3) DEFAULT NULL,
  `statut` VARCHAR(20) DEFAULT 'confirmée',
  `date_commande` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paiement` VARCHAR(20) DEFAULT 'especes',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ligne_commande` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_commande` INT(11) DEFAULT NULL,
  `id_produit` INT(11) DEFAULT NULL,
  `quantite` DECIMAL(8,3) NOT NULL DEFAULT 0.000,
  `prix` DECIMAL(8,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lc_commande` (`id_commande`),
  KEY `idx_lc_produit` (`id_produit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
--  4. ASSOCIATIONS & DONS
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `association` (
  `id_association` INT(11) NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `adresse` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `telephone` VARCHAR(30) NOT NULL,
  `date_creation` DATE DEFAULT NULL,
  `domaine` VARCHAR(60) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_association`),
  KEY `idx_association_domaine` (`domaine`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `don` (
  `id_don` INT(11) NOT NULL AUTO_INCREMENT,
  `type_don` ENUM('financier','alimentaire','materiel') NOT NULL,
  `montant` DECIMAL(10,2) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `date_don` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nom_donneur` VARCHAR(100) NOT NULL,
  `email_donneur` VARCHAR(100) NOT NULL,
  `statut` ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
  `id_association` INT(11) NOT NULL,
  `id_utilisateur` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id_don`),
  KEY `idx_don_association` (`id_association`),
  KEY `idx_don_statut` (`statut`),
  KEY `idx_don_utilisateur` (`id_utilisateur`),
  CONSTRAINT `don_association_fk` FOREIGN KEY (`id_association`) REFERENCES `association` (`id_association`) ON DELETE CASCADE,
  CONSTRAINT `don_utilisateur_fk` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================
--  DONNÉES (INSERT IGNORE : ne remplace jamais une ligne existante)
-- =====================================================================

INSERT IGNORE INTO `utilisateur` (`id`, `nom`, `prenom`, `email`, `password`, `role`, `type_user`, `statut`, `photo`, `langue`, `notification_email`, `notification_site`, `date_creation`) VALUES
(1, 'Admin', 'Admin', 'admin@ferme.tn', '$2y$10$pjiQRyW1Ob0R2jxn88oCLuEJdOLPBMUCMO1LFU.RJ8IZX.WOfZ3lS', 'admin', 'consommateur', 'actif', NULL, 'fr', 1, 1, '2026-12-02 20:08:20');

INSERT IGNORE INTO `fermes` (`id`, `nom`, `emplacement`, `aire`, `type_agriculture`, `description`) VALUES
(1, 'Ferme El Baraka', 'Béja', 20.00, 'Céréaliculture', 'Exploitation familiale de blé dur et d''orge, menée en rotation des cultures.'),
(2, 'Domaine des Oliviers', 'Sfax', 15.00, 'Arboriculture', 'Huile d''olive pressée à froid sur le domaine.'),
(3, 'Jardin du Cap Bon', 'Nabeul', 12.00, 'Maraîchage', 'Légumes et agrumes de saison, récoltés à la commande.');

INSERT IGNORE INTO `produits` (`id`, `nom`, `categorie`, `prix`, `quantite_stock`, `unite`, `date_recolte`, `ferme_id`) VALUES
(1, 'Blé dur', 'Céréales', 2.40, 1200, 'kg', '2026-06-20', 1),
(2, 'Orge', 'Céréales', 1.80, 800, 'kg', '2026-06-18', 1),
(3, 'Fèves sèches', 'Légumineuses', 4.50, 0, 'kg', '2026-05-30', 1),
(4, 'Huile d''olive', 'Huiles', 28.00, 40, 'L', '2025-12-05', 2),
(5, 'Tomates', 'Légumes', 2.20, 300, 'kg', '2026-11-20', 3),
(6, 'Oranges', 'Fruits', 1.90, 500, 'kg', '2026-11-18', 3);

INSERT IGNORE INTO `produit` (`id`, `nom`, `prix`, `quantite_stock`, `categorie`) VALUES
(1, 'Tomates', 3.50, 35.000, 'Légumes'),
(2, 'Pommes de terre', 2.00, 42.000, 'Légumes'),
(3, 'Carottes', 2.50, 30.000, 'Légumes'),
(5, 'Poivrons', 4.00, 22.500, 'Légumes'),
(6, 'Aubergines', 3.20, 24.000, 'Légumes'),
(7, 'Oignons', 1.80, 44.000, 'Légumes'),
(8, 'Concombres', 2.20, 0.000, 'Légumes'),
(9, 'Ail', 9.00, 8.500, 'Légumes'),
(10, 'Laitue', 2.00, 18.000, 'Légumes'),
(13, 'Brocoli', 4.50, 9.650, 'Légumes'),
(16, 'Maïs', 2.50, 27.800, 'Légumes'),
(17, 'Oranges', 4.50, 37.500, 'Fruits'),
(18, 'Citrons', 3.50, 31.050, 'Fruits'),
(19, 'Fraises', 9.00, 0.000, 'Fruits'),
(21, 'Pommes', 5.00, 41.000, 'Fruits'),
(22, 'Bananes', 6.00, 15.500, 'Fruits'),
(23, 'Raisins', 8.00, 8.250, 'Fruits'),
(24, 'Pastèque', 1.50, 60.000, 'Fruits'),
(25, 'Melon', 2.50, 24.750, 'Fruits'),
(26, 'Pêches', 6.50, 19.000, 'Fruits'),
(31, 'Piments', 6.00, 15.000, 'Légumes'),
(32, 'Poires', 5.50, 22.000, 'Fruits'),
(33, 'Cerises', 14.00, 10.750, 'Fruits'),
(34, 'Ananas', 8.00, 9.150, 'Fruits'),
(35, 'Mangues', 12.00, 14.000, 'Fruits'),
(36, 'Kiwis', 9.00, 15.900, 'Fruits'),
(37, 'Avocats', 11.00, 10.000, 'Fruits');

INSERT IGNORE INTO `association` (`id_association`, `nom`, `description`, `adresse`, `email`, `telephone`, `date_creation`, `domaine`, `image`) VALUES
(1, 'Association Terre Verte', 'Nous mobilisons des bénévoles pour planter des arbres, protéger les sols et sensibiliser les jeunes à l''agriculture durable dans les zones rurales.', '12 rue des Oliviers, Tunis', 'contact@terreverte.tn', '+216 71 234 567', '2018-03-12', 'Environnement', 'assets/uploads/associations/terre-verte.svg'),
(2, 'Panier Solidaire', 'Chaque semaine, nous collectons des produits frais auprès des fermes partenaires et les distribuons aux familles en difficulté.', '5 avenue de la Liberté, Sfax', 'contact@paniersolidaire.tn', '+216 74 456 789', '2020-09-01', 'Alimentation', 'assets/uploads/associations/panier-solidaire.svg'),
(3, 'Lire pour Grandir', 'Nous installons des bibliothèques de quartier et accompagnons les enfants dans l''apprentissage de la lecture.', '8 rue Ibn Khaldoun, Nabeul', 'contact@lirepourgrandir.tn', '+216 72 345 678', '2016-06-20', 'Éducation', 'assets/uploads/associations/lire-grandir.svg');

INSERT IGNORE INTO `don` (`id_don`, `type_don`, `montant`, `description`, `date_don`, `nom_donneur`, `email_donneur`, `statut`, `id_association`, `id_utilisateur`) VALUES
(1, 'financier', 150.00, 'Soutien aux plantations d''arbres', '2026-12-02 20:08:20', 'Sami Ben Ali', 'sami.benali@example.tn', 'en_attente', 1, NULL),
(2, 'alimentaire', NULL, 'Deux cartons de conserves et de farine', '2026-12-02 20:08:20', 'Ines Trabelsi', 'ines.trabelsi@example.tn', 'accepte', 2, NULL);

INSERT IGNORE INTO `commande` (`id`, `prenom`, `nom_client`, `telephone`, `email`, `adresse`, `mode`, `frais`, `note`, `total`, `statut`, `date_commande`, `paiement`) VALUES
(1, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 5.000, '10', 30.000, 'confirmée', '2026-11-20 14:20:58', 'especes'),
(2, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 5.000, '', 62.500, 'confirmée', '2026-11-20 14:21:52', 'especes'),
(3, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 5.000, '', 49.000, 'confirmée', '2026-11-20 14:51:38', 'especes'),
(4, 'Ghliss', 'Achref', '21366563', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 5.000, '10', 29.900, 'confirmée', '2026-11-20 18:11:57', 'especes'),
(5, 'Ghliss', 'Achref', '21366563', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 5.000, '', 29.900, 'confirmée', '2026-11-20 18:14:01', 'especes'),
(6, 'bakini', 'nadia', '99262104', 'nadiabakini2@gmail.com', 'ariana ville', 'livraison', 5.000, '9', 71.000, 'confirmée', '2026-11-20 18:29:45', 'especes'),
(7, 'bakini', 'nadia', '99262104', 'nadiabakini2@gmail.com', 'Retrait à la ferme', 'retrait', 0.000, '', 48.330, 'confirmée', '2026-11-20 18:54:18', 'especes'),
(8, 'bakini', 'nadia', '99262104', 'nadiabakini2@gmail.com', 'ariana ville', 'livraison', 5.000, '', 32.100, 'confirmée', '2026-11-20 19:10:27', 'especes'),
(9, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 0.000, '10', 45.025, 'confirmée', '2026-11-22 11:00:40', 'especes'),
(10, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 3.000, '8.5', 21.875, 'confirmée', '2026-11-22 11:13:18', 'especes'),
(11, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 3.000, '', 45.800, 'confirmée', '2026-11-22 11:29:17', 'especes'),
(12, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 3.000, '', 15.950, 'confirmée', '2026-11-24 09:54:00', 'especes'),
(13, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 3.000, '', 31.950, 'confirmée', '2026-11-24 20:45:02', 'especes'),
(14, 'Ghliss', 'Haythem', '22395745', 'ghliss.haythem6@gmail.com', 'ariana ville', 'livraison', 3.000, '', 5.250, 'confirmée', '2026-12-02 20:45:26', 'especes');

INSERT IGNORE INTO `ligne_commande` (`id`, `id_commande`, `id_produit`, `quantite`, `prix`) VALUES
(1, 1, 27, 1.000, 7.00),
(2, 1, 22, 1.000, 6.00),
(3, 1, 29, 2.000, 6.00),
(4, 2, 20, 2.000, 15.00),
(5, 2, 23, 2.000, 8.00),
(6, 2, 3, 1.000, 2.50),
(7, 2, 4, 3.000, 3.00),
(8, 3, 22, 2.000, 6.00),
(9, 3, 23, 2.000, 8.00),
(10, 3, 13, 2.000, 4.50),
(11, 3, 11, 2.000, 3.50),
(12, 4, 6, 2.000, 3.20),
(13, 4, 9, 1.000, 9.00),
(14, 4, 12, 2.000, 3.00),
(15, 4, 11, 1.000, 3.50),
(16, 5, 6, 2.000, 3.20),
(17, 5, 9, 1.000, 9.00),
(18, 5, 12, 2.000, 3.00),
(19, 5, 11, 1.000, 3.50),
(20, 6, 22, 1.000, 6.00),
(21, 6, 18, 1.000, 3.50),
(22, 6, 29, 1.000, 6.00),
(23, 6, 9, 1.000, 9.00),
(24, 6, 23, 1.000, 8.00),
(25, 6, 13, 1.000, 4.50),
(26, 6, 3, 1.000, 2.50),
(27, 6, 1, 2.000, 3.50),
(28, 6, 2, 3.000, 2.00),
(29, 6, 5, 1.000, 4.00),
(30, 6, 10, 1.000, 2.00),
(31, 6, 11, 1.000, 3.50),
(32, 6, 30, 1.000, 4.00),
(33, 7, 22, 0.500, 6.00),
(34, 7, 18, 0.250, 3.50),
(35, 7, 29, 0.500, 6.00),
(36, 7, 9, 0.300, 9.00),
(37, 7, 23, 0.500, 8.00),
(38, 7, 13, 0.500, 4.50),
(39, 7, 3, 0.500, 2.50),
(40, 7, 1, 2.000, 3.50),
(41, 7, 2, 3.000, 2.00),
(42, 7, 5, 1.000, 4.00),
(43, 7, 10, 0.500, 2.00),
(44, 7, 11, 0.500, 3.50),
(45, 7, 30, 2.000, 4.00),
(46, 7, 27, 0.500, 7.00),
(47, 8, 10, 0.500, 2.00),
(48, 8, 1, 1.000, 3.50),
(49, 8, 2, 2.000, 2.00),
(50, 8, 5, 0.500, 4.00),
(51, 8, 7, 1.000, 1.80),
(52, 8, 11, 0.500, 3.50),
(53, 8, 4, 0.500, 3.00),
(54, 8, 13, 0.500, 4.50),
(55, 8, 3, 1.000, 2.50),
(56, 8, 9, 0.200, 9.00),
(57, 8, 21, 1.000, 5.00),
(58, 9, 34, 0.600, 8.00),
(59, 9, 37, 0.750, 11.00),
(60, 9, 36, 1.850, 9.00),
(61, 9, 13, 1.350, 4.50),
(62, 9, 3, 1.500, 2.50),
(63, 9, 16, 2.200, 2.50),
(64, 10, 25, 0.250, 2.50),
(65, 10, 32, 1.500, 5.50),
(66, 10, 23, 1.250, 8.00),
(67, 11, 33, 1.250, 14.00),
(68, 11, 37, 2.300, 11.00),
(69, 12, 36, 0.250, 9.00),
(70, 12, 18, 0.700, 3.50),
(71, 12, 37, 0.500, 11.00),
(72, 12, 32, 0.500, 5.50),
(73, 13, 37, 2.450, 11.00),
(74, 13, 34, 0.250, 8.00),
(75, 14, 17, 0.500, 4.50);
