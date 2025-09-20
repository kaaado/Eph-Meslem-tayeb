-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 20, 2025 at 06:54 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hospital_stock`
--

-- --------------------------------------------------------

--
-- Table structure for table `commandes`
--

CREATE TABLE `commandes` (
  `id` int(11) NOT NULL,
  `id_service` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `date_commande` datetime DEFAULT current_timestamp(),
  `statut` enum('en_attente','approuve','refusee','livree') DEFAULT 'en_attente',
  `id_chef_service` int(11) DEFAULT NULL,
  `id_produit` int(11) NOT NULL,
  `observation` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `commandes`
--

INSERT INTO `commandes` (`id`, `id_service`, `id_user`, `date_commande`, `statut`, `id_chef_service`, `id_produit`, `observation`) VALUES
(1, 9, 43, '2025-06-14 13:34:09', 'approuve', 43, 0, ''),
(2, 9, 43, '2025-06-14 13:34:17', 'approuve', 43, 0, ''),
(3, 9, 43, '2025-06-14 13:34:32', 'approuve', 43, 0, ''),
(4, 9, 43, '2025-06-14 13:57:50', 'approuve', 43, 0, ''),
(5, 9, 43, '2025-06-14 13:58:08', 'refusee', 43, 0, ''),
(6, 9, 43, '2025-06-14 14:06:59', 'approuve', 43, 0, ''),
(7, 9, 43, '2025-06-14 14:07:19', 'approuve', 43, 0, ''),
(8, 4, 44, '2025-06-15 18:10:56', 'approuve', 44, 0, ''),
(9, 4, 44, '2025-06-16 00:01:45', 'approuve', 44, 0, ''),
(10, NULL, 43, '2025-06-16 00:08:34', 'approuve', 43, 0, ''),
(11, NULL, 43, '2025-06-20 18:07:00', 'approuve', 43, 0, ''),
(12, NULL, 43, '2025-06-20 18:09:59', 'approuve', 43, 0, ''),
(13, NULL, 43, '2025-06-20 18:10:04', 'refusee', 43, 0, ''),
(14, NULL, 43, '2025-06-20 18:10:09', 'approuve', 43, 0, '');

-- --------------------------------------------------------

--
-- Table structure for table `commande_details`
--

CREATE TABLE `commande_details` (
  `id` int(11) NOT NULL,
  `id_commande` int(11) DEFAULT NULL,
  `id_produit` int(11) DEFAULT NULL,
  `quantite` int(11) DEFAULT NULL,
  `quantite_approve` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `commande_details`
--

INSERT INTO `commande_details` (`id`, `id_commande`, `id_produit`, `quantite`, `quantite_approve`) VALUES
(1, 1, 7, 11, 11),
(2, 2, 777, 10, 4),
(3, 3, 763, 5, 5),
(4, 3, 804, 7, 7),
(5, 4, 811, 2, 2),
(6, 5, 777, 8, NULL),
(7, 6, 4, 10, 10),
(8, 7, 756, 10, 2),
(9, 7, 28, 2, 2),
(10, 8, 7, 11, 11),
(11, 9, 4, 4, 4),
(12, 10, 7, 7, 7),
(13, 11, 7, 10, 10),
(14, 12, 4, 10, 10),
(15, 13, 35, 1, NULL),
(16, 14, 55, 2, 2);

-- --------------------------------------------------------

--
-- Table structure for table `entreprises`
--

CREATE TABLE `entreprises` (
  `id` int(11) NOT NULL,
  `nom_entreprise` varchar(255) NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `date_intervention` date NOT NULL,
  `id_reparation` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `entreprises`
--

INSERT INTO `entreprises` (`id`, `nom_entreprise`, `prix`, `date_intervention`, `id_reparation`, `created_at`) VALUES
(1, 'Jdid', 10.00, '2025-06-09', 2, '2025-06-14 13:40:04');

-- --------------------------------------------------------

--
-- Table structure for table `fournisseurs`
--

CREATE TABLE `fournisseurs` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `contact` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fournisseurs`
--

INSERT INTO `fournisseurs` (`id`, `nom`, `contact`, `email`, `status`) VALUES
(1, 'four', '0555555555', 'four@gmail.com', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_sequence`
--

CREATE TABLE `inventory_sequence` (
  `id` int(11) NOT NULL,
  `last_value` int(11) NOT NULL DEFAULT 0,
  `updated_by` varchar(100) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_sequence`
--

INSERT INTO `inventory_sequence` (`id`, `last_value`, `updated_by`, `user_id`, `updated_at`, `notes`) VALUES
(1, 12, 'Admin principal', NULL, '2025-06-14 12:34:44', 'Approved command 3'),
(2, 16, 'Admin principal', NULL, '2025-06-14 12:34:50', 'Approved command 2'),
(3, 27, 'Admin principal', NULL, '2025-06-14 12:34:51', 'Approved command 1'),
(4, 99, 'Admin principal', 43, '2025-06-14 12:57:27', 'bgitha haka'),
(5, 101, 'Admin principal', NULL, '2025-06-14 12:58:22', 'Approved command 4'),
(6, 101, 'Admin principal', NULL, '2025-06-14 13:08:15', 'Approved command 6'),
(7, 103, 'Admin principal', NULL, '2025-06-14 13:08:19', 'Approved command 7'),
(8, 114, 'Économe principal', NULL, '2025-06-15 17:11:06', 'Approved command 8'),
(9, 114, 'Économe principal', NULL, '2025-06-15 23:01:56', 'Approved command 9'),
(10, 121, 'Admin principal', NULL, '2025-06-15 23:08:41', 'Approved command 10'),
(11, 131, 'Admin principal', NULL, '2025-06-20 17:07:06', 'Approved command 11'),
(12, 131, 'Admin principal', NULL, '2025-06-20 17:11:45', 'Approved command 12'),
(13, 131, 'Admin principal', NULL, '2025-06-20 17:12:14', 'Approved command 14');

-- --------------------------------------------------------

--
-- Table structure for table `product_inventory_items`
--

CREATE TABLE `product_inventory_items` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `inventory_number` int(11) NOT NULL,
  `status` enum('available','used','reserved','printed') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `availablilaty` enum('available','used','reserved') DEFAULT 'available',
  `command_id` int(11) DEFAULT NULL,
  `reserved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_inventory_items`
--

INSERT INTO `product_inventory_items` (`id`, `product_id`, `inventory_number`, `status`, `created_at`, `availablilaty`, `command_id`, `reserved_at`) VALUES
(1, 763, 1, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(2, 763, 2, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(3, 763, 3, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(4, 763, 4, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(5, 763, 5, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(6, 804, 6, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(7, 804, 7, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(8, 804, 8, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(9, 804, 9, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(10, 804, 10, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(11, 804, 11, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(12, 804, 12, 'available', '2025-06-14 12:34:44', 'used', 3, '2025-06-14 13:34:44'),
(13, 777, 13, 'available', '2025-06-14 12:34:50', 'used', 2, '2025-06-14 13:34:50'),
(14, 777, 14, 'printed', '2025-06-14 12:34:50', 'used', 2, '2025-06-14 13:34:50'),
(15, 777, 15, 'available', '2025-06-14 12:34:50', 'used', 2, '2025-06-14 13:34:50'),
(16, 777, 16, 'printed', '2025-06-14 12:34:50', 'used', 2, '2025-06-14 13:34:50'),
(17, 7, 17, 'printed', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(18, 7, 18, 'printed', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(19, 7, 19, 'printed', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(20, 7, 20, 'printed', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(21, 7, 21, 'printed', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(22, 7, 22, 'available', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(23, 7, 23, 'available', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(24, 7, 24, 'available', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(25, 7, 25, 'available', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(26, 7, 26, 'available', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(27, 7, 27, 'available', '2025-06-14 12:34:51', 'used', 1, '2025-06-14 13:34:51'),
(28, 811, 100, 'printed', '2025-06-14 12:58:22', 'used', 4, '2025-06-14 13:58:22'),
(29, 811, 101, 'printed', '2025-06-14 12:58:22', 'used', 4, '2025-06-14 13:58:22'),
(30, 756, 102, 'available', '2025-06-14 13:08:19', 'used', 7, '2025-06-14 14:08:19'),
(31, 756, 103, 'available', '2025-06-14 13:08:19', 'used', 7, '2025-06-14 14:08:19'),
(32, 7, 104, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(33, 7, 105, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(34, 7, 106, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(35, 7, 107, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(36, 7, 108, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(37, 7, 109, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(38, 7, 110, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(39, 7, 111, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(40, 7, 112, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(41, 7, 113, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(42, 7, 114, 'available', '2025-06-15 17:11:06', 'used', 8, '2025-06-15 18:11:06'),
(43, 7, 115, 'available', '2025-06-15 23:08:41', 'used', 10, '2025-06-16 00:08:41'),
(44, 7, 116, 'available', '2025-06-15 23:08:41', 'used', 10, '2025-06-16 00:08:41'),
(45, 7, 117, 'available', '2025-06-15 23:08:41', 'used', 10, '2025-06-16 00:08:41'),
(46, 7, 118, 'available', '2025-06-15 23:08:41', 'used', 10, '2025-06-16 00:08:41'),
(47, 7, 119, 'available', '2025-06-15 23:08:41', 'used', 10, '2025-06-16 00:08:41'),
(48, 7, 120, 'available', '2025-06-15 23:08:41', 'used', 10, '2025-06-16 00:08:41'),
(49, 7, 121, 'available', '2025-06-15 23:08:41', 'used', 10, '2025-06-16 00:08:41'),
(50, 7, 122, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(51, 7, 123, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(52, 7, 124, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(53, 7, 125, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(54, 7, 126, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(55, 7, 127, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(56, 7, 128, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(57, 7, 129, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(58, 7, 130, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06'),
(59, 7, 131, 'available', '2025-06-20 17:07:06', 'used', 11, '2025-06-20 18:07:06');

-- --------------------------------------------------------

--
-- Table structure for table `produits`
--

CREATE TABLE `produits` (
  `id` int(11) NOT NULL,
  `nom_produit` varchar(100) NOT NULL,
  `categorie` varchar(100) DEFAULT NULL,
  `quantite` int(11) NOT NULL DEFAULT 0,
  `id_fournisseur` int(11) DEFAULT NULL,
  `date_ajout` timestamp NOT NULL DEFAULT current_timestamp(),
  `prix` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `quantite_min` int(11) DEFAULT 0,
  `inventaire` varchar(3) NOT NULL DEFAULT 'oui',
  `prix_history` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT json_array() CHECK (json_valid(`prix_history`)),
  `date_history` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT json_array() CHECK (json_valid(`date_history`)),
  `quantite_history` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT 'json_array()',
  `four_history` longtext DEFAULT '[]' CHECK (json_valid(`four_history`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `produits`
--

INSERT INTO `produits` (`id`, `nom_produit`, `categorie`, `quantite`, `id_fournisseur`, `date_ajout`, `prix`, `description`, `quantite_min`, `inventaire`, `prix_history`, `date_history`, `quantite_history`, `four_history`) VALUES
(1, 'ads', 'Médicament', 6996, 1, '2025-05-24 23:56:27', 50.00, 'dsa', 5, 'non', '[\"12.00\",\"18.00\",\"15.00\",\"19.00\",\"50.00\",\"50.00\",\"50.00\",\"50.00\",\"50.00\"]', '[\"2025-05-15 21:38:38\",\"2025-05-15 21:39:03\",\"2025-05-15 21:39:29\",\"2025-05-15 21:42:07\",\"2025-05-15 21:42:31\",\"2025-05-22 00:22:28\",\"2025-05-22 00:35:08\",\"2025-05-25 00:56:17\",\"2025-05-25 00:56:27\"]', '[100,110,220,440,438,438,876,1752,3504]', '[1,1,1,1,1,1,1,1,1]'),
(4, 'vitmine c', '', 1951, 1, '2025-05-15 21:52:58', 110.00, 'asda', 12222, 'non', '[\"120.00\"]', '[\"2025-05-15 22:52:58\"]', '[1000]', '[1]'),
(5, 'vitmine b', '', 2330, 1, '2025-04-21 18:44:53', 1.00, '1sd', 1320, 'non', '[]', '[]', '[]', NULL),
(7, 'ad', 'Outillage médical', 1465, 1, '2025-05-15 20:22:23', 15.00, '12', 123, 'oui', '[\"12.00\"]', '[\"2025-05-15 21:22:23\"]', '[1454]', '[1]'),
(8, 'LIDOCAINE/ADRENALINE', 'Médicaments', 3996, 1, '2025-04-21 17:37:44', 79.09, 'Anesthésique local', 2400, 'non', '[]', '[]', '[]', NULL),
(9, 'LIDOCAINE', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 834.50, 'Anesthésique local pur', 2, 'non', '[]', '[]', '[]', NULL),
(10, 'MEPIVACAINE/ADRENALINE', 'Médicaments', 7997, 1, '2025-04-21 17:37:44', 937.45, 'Anesthésique local combiné', 4800, 'non', '[]', '[]', '[]', NULL),
(11, 'MEPIVACAINE/NORADRENALINE', 'Médicaments', 1200, 1, '2025-04-21 17:37:44', 25.00, 'Anesthésique local avec vasoconstricteur', 720, 'non', '[]', '[]', '[]', NULL),
(12, 'PANCURONIUM', 'Médicaments', 200, 1, '2025-04-21 17:37:44', 52.82, 'Relaxant musculaire', 120, 'non', '[]', '[]', '[]', NULL),
(13, 'VECURONIUM BROMURE', 'Médicaments', 200, 1, '2025-04-21 17:37:44', 269.86, 'Relaxant musculaire non dépolarisant', 120, 'non', '[]', '[]', '[]', NULL),
(14, 'ACETYLSALICYLATE DE LYSINE', 'Médicaments', 0, 1, '2025-04-21 17:37:44', 50.50, 'Analgésique et anti-inflammatoire', 636, 'non', '[]', '[]', '[]', NULL),
(17, 'PROPARACETAMOL', 'Médicaments', 2348, 1, '2025-04-21 17:37:44', 235.00, 'Forme injectable de paracétamol', 1409, 'non', '[]', '[]', '[]', NULL),
(18, 'DEXTROMORAMIDE', 'Médicaments', 0, 1, '2025-04-21 17:37:44', 0.00, 'Analgésique opioïde', 0, 'non', '[]', '[]', '[]', NULL),
(19, 'TETRACOSACTIDE', 'Médicaments', 1, 1, '2025-04-21 17:37:44', 81.16, 'Hormone corticotrope', 1, 'non', '[]', '[]', '[]', NULL),
(20, 'TETRACOSACTIDE', 'Médicaments', 1, 1, '2025-04-21 17:37:44', 65.69, 'Hormone pour diagnostic', 1, 'non', '[]', '[]', '[]', NULL),
(21, 'DICLOFENAC', 'Médicaments', 2876, 1, '2025-04-21 17:37:44', 47.99, 'Anti-inflammatoire non stéroïdien', 1726, 'non', '[]', '[]', '[]', NULL),
(22, 'DICLOFENAC', 'Médicaments', 240, 1, '2025-04-21 17:37:44', 3.20, 'Anti-inflammatoire oral', 144, 'non', '[]', '[]', '[]', NULL),
(23, 'DICLOFENAC', 'Médicaments', 16, 1, '2025-04-21 17:37:44', 5.50, 'Anti-inflammatoire topique', 10, 'non', '[]', '[]', '[]', NULL),
(24, 'ALPHA-AMYLASE', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 0.00, 'Enzyme pour digestion', 1, 'non', '[]', '[]', '[]', NULL),
(25, 'ALPHA-AMYLASE', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 0.00, 'Enzyme digestive', 1, 'non', '[]', '[]', '[]', NULL),
(26, 'ADRENALINE', 'Médicaments', 4912, 1, '2025-05-24 23:57:16', 22.81, 'Hormone et médicament d’urgence', 1474, 'non', '[\"22.81\"]', '[\"2025-05-25 00:57:16\"]', '[2456]', '[1]'),
(27, 'NIFEDIPINE', 'Médicaments', 80, 1, '2025-04-21 17:37:44', 4.06, 'Antihypertenseur', 1, 'non', '[]', '[]', '[]', NULL),
(28, 'NIFEDIPINE LP', 'Médicaments', 394, 1, '2025-04-21 17:37:44', 7.39, 'Antihypertenseur à libération prolongée', 240, 'non', '[]', '[]', '[]', NULL),
(29, 'ISOSORBIDE DINITRATE', 'Médicaments', 80, 1, '2025-04-21 17:37:44', 1.84, 'Vasodilatateur coronarien', 48, 'non', '[]', '[]', '[]', NULL),
(30, 'ISOSORBIDE DINITRATE', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 1.14, 'Vasodilatateur oral', 5, 'non', '[]', '[]', '[]', NULL),
(31, 'AMIODARONE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 4.97, 'Antiarythmique', 24, 'non', '[]', '[]', '[]', NULL),
(32, 'DISOPYRAMIDE LP', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 0.01, 'Antiarythmique à libération prolongée', 2, 'non', '[]', '[]', '[]', NULL),
(33, 'CAPTOPRIL', 'Médicaments', 3120, 1, '2025-04-21 17:37:44', 3.96, 'Inhibiteur de l’ECA', 1872, 'non', '[]', '[]', '[]', NULL),
(34, 'CLONIDINE', 'Médicaments', 2371, 1, '2025-04-21 17:37:44', 32.40, 'Antihypertenseur central', 1447, 'non', '[]', '[]', '[]', NULL),
(35, 'DIHYDRALAZINE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 956.46, 'Vasodilatateur périphérique', 24, 'non', '[]', '[]', '[]', NULL),
(36, 'METHYLDOPA', 'Médicaments', 240, 1, '2025-04-21 17:37:44', 72.28, 'Antihypertenseur pour grossesse', 1, 'non', '[]', '[]', '[]', NULL),
(37, 'ACEBUTOLOL', 'Médicaments', 0, 1, '2025-05-15 20:33:25', 12.00, 'Bêta-bloquant', 12, 'non', '[\"90.73\",\"12.00\"]', '[\"2025-05-15 21:13:37\",\"2025-05-15 21:33:25\"]', '[1,1]', '[1,1]'),
(38, 'PROPRANOLOL', 'Médicaments', 80, 1, '2025-04-21 17:37:44', 28.11, 'Bêta-bloquant non sélectif', 48, 'non', '[]', '[]', '[]', NULL),
(39, 'DESLANOSIDE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 108.39, 'Cardiotonique', 24, 'non', '[]', '[]', '[]', NULL),
(40, 'DIGOXINE', 'Médicaments', 120, 1, '2025-04-21 17:37:44', 9.51, 'Cardiotonique digitalique', 72, 'non', '[]', '[]', '[]', NULL),
(41, 'DIGOXINE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 61.75, 'Digitalique pour insuffisance cardiaque', 24, 'non', '[]', '[]', '[]', NULL),
(42, 'ISOPRENALINE', 'Médicaments', 20, 1, '2025-04-21 17:37:44', 27.82, 'Sympathomimétique', 12, 'non', '[]', '[]', '[]', NULL),
(43, 'FUROSEMIDE', 'Médicaments', 2740, 1, '2025-04-21 17:37:44', 6.55, 'DiBuckets de l’anse', 1644, 'non', '[]', '[]', '[]', NULL),
(44, 'FUROSEMIDE', 'Médicaments', 200, 1, '2025-04-21 17:37:44', 130.13, 'Diurétique injectable', 120, 'non', '[]', '[]', '[]', NULL),
(45, 'FUROSEMIDE', 'Médicaments', 400, 1, '2025-04-21 17:37:44', 6.48, 'Diurétique oral', 240, 'non', '[]', '[]', '[]', NULL),
(46, 'FUROSEMIDE', 'Médicaments', 80, 1, '2025-04-21 17:37:44', 6.48, 'Diurétique pour œdème', 48, 'non', '[]', '[]', '[]', NULL),
(47, 'HYDROCHLOROTHIAZIDE/AMILORIDE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 96.94, 'Diurétique combiné', 24, 'non', '[]', '[]', '[]', NULL),
(48, 'SPIRONOLACTONE MICRONISEE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 19.48, 'Diurétique épargneur de potassium', 24, 'non', '[]', '[]', '[]', NULL),
(49, 'TULLE OU GAZE AVEC BAUME DU PEROU', 'Consommables', 16, 1, '2025-04-21 17:37:44', 132.00, 'Pansement cicatrisant', 10, 'non', '[]', '[]', '[]', NULL),
(50, 'OXYDE DE ZINC/HUILE DE FOIE DE POISSON', 'Consommables', 8, 1, '2025-04-21 17:37:44', 67.32, 'Pansement protecteur', 5, 'non', '[]', '[]', '[]', NULL),
(51, 'CHLORTETRACYCLINE', 'Médicaments', 0, 1, '2025-04-21 17:37:44', 0.00, 'Antibiotique topique', 0, 'non', '[]', '[]', '[]', NULL),
(52, 'TULLE GRAS AVEC ANTIBIOTIQUE', 'Consommables', 4520, 1, '2025-04-21 17:37:44', 154.44, 'Pansement antibiotique', 2712, 'non', '[]', '[]', '[]', NULL),
(53, 'TULLE OU GAZE AVEC CORTICOIDES', 'Consommables', 20, 1, '2025-04-21 17:37:44', 82.25, 'Pansement anti-inflammatoire', 12, 'non', '[]', '[]', '[]', NULL),
(54, 'MERCUROBUTOL', 'Consommables', 4, 1, '2025-04-21 17:37:44', 261.60, 'Antiseptique mercuriel', 2, 'non', '[]', '[]', '[]', NULL),
(55, 'OXYQUINOLEINE/ACIDE SALICYLIQUE', 'Consommables', 2098, 1, '2025-04-21 17:37:44', 345.26, 'Antiseptique combiné', 1260, 'non', '[]', '[]', '[]', NULL),
(56, 'PERMANGANATE DE POTASSIUM', 'Consommables', 100, 1, '2025-04-21 17:37:44', 25.70, 'Antiseptique et désinfectant', 60, 'non', '[]', '[]', '[]', NULL),
(57, 'POLYVIDONE IODEE', 'Consommables', 4, 1, '2025-04-21 17:37:44', 97.20, 'Antiseptique iodé', 2, 'non', '[]', '[]', '[]', NULL),
(58, 'POLYVIDONE IODEE', 'Consommables', 4276, 1, '2025-04-21 17:37:44', 91.20, 'Antiseptique pour plaies', 2566, 'non', '[]', '[]', '[]', NULL),
(59, 'BENZOATE DE BENZYLE', 'Médicaments', 48, 1, '2025-05-21 22:51:21', 65.11, 'Traitement de la gale', 14, 'non', '[\"65.11\"]', '[\"2025-05-21 23:51:21\"]', '[24]', '[1]'),
(60, 'CARBIMAZOLE', 'Médicaments', 37, 1, '2025-04-21 17:37:44', 0.00, 'Antithyroïdien', 24, 'non', '[]', '[]', '[]', NULL),
(61, 'DEXAMETHASONE', 'Médicaments', 116, 1, '2025-04-21 17:37:44', 77.72, 'Corticostéroïde', 70, 'non', '[]', '[]', '[]', NULL),
(62, 'HYDROCORTISONE HEMISUCCINATE', 'Médicaments', 400, 1, '2025-04-21 17:37:44', 0.00, 'Corticostéroïde injectable', 240, 'non', '[]', '[]', '[]', NULL),
(63, 'HYDROCORTISONE HEMISUCCINATE', 'Médicaments', 2720, 1, '2025-04-21 17:37:44', 43.60, 'Corticostéroïde systémique', 1632, 'non', '[]', '[]', '[]', NULL),
(64, 'METHYLPREDNISOLONE', 'Médicaments', 2460, 1, '2025-04-21 17:37:44', 75.39, 'Corticostéroïde anti-inflammatoire', 1476, 'non', '[]', '[]', '[]', NULL),
(65, 'METHYLPREDNISOLONE', 'Médicaments', 3404, 1, '2025-04-21 17:37:44', 66.05, 'Corticostéroïde oral', 2042, 'non', '[]', '[]', '[]', NULL),
(66, 'PREDNISONE BASE', 'Médicaments', 120, 1, '2025-04-21 17:37:44', 2.27, 'Corticostéroïde de base', 72, 'non', '[]', '[]', '[]', NULL),
(67, 'RANITIDINE', 'Médicaments', 2280, 1, '2025-04-21 17:37:44', 67.16, 'Inhibiteur H2 pour ulcères', 1368, 'non', '[]', '[]', '[]', NULL),
(68, 'RANITIDINE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 6.45, 'Anti-acide gastrique', 24, 'non', '[]', '[]', '[]', NULL),
(69, 'HYDROXYDE D\'ALUMINIUM ET DE MAGNESIUM', 'Médicaments', 160, 1, '2025-04-21 17:37:44', 150.24, 'Anti-acide', 96, 'non', '[]', '[]', '[]', NULL),
(70, 'PHOSPHATE D\'ALUMINIUM', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 235.19, 'Anti-acide phosphate', 2, 'non', '[]', '[]', '[]', NULL),
(71, 'NIFUROXAZIDE', 'Médicaments', 112, 1, '2025-04-21 17:37:44', 72.36, 'Antidiarrhéique', 67, 'non', '[]', '[]', '[]', NULL),
(72, 'NIFUROXAZIDE', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 138.20, 'Antidiarrhéique oral', 2, 'non', '[]', '[]', '[]', NULL),
(73, 'TILIQUINOL/TILBROQUINOL', 'Médicaments', 16, 1, '2025-04-21 17:37:44', 118.39, 'Antidiarrhéique combiné', 1, 'non', '[]', '[]', '[]', NULL),
(74, 'ATROPINE PURE', 'Médicaments', 40, 1, '2025-05-21 22:45:39', 15.00, 'Anticholinergique', 12, 'non', '[\"12.70\"]', '[\"2025-05-21 23:45:39\"]', '[20]', '[1]'),
(75, 'BROMURE DE N.BUTYLHYOSCINE', 'Médicaments', 72, 1, '2025-04-21 17:37:44', 52.87, 'Antispasmodique', 1, 'non', '[]', '[]', '[]', NULL),
(76, 'BROMURE DE N.BUTYLHYOSCINE', 'Médicaments', 8, 1, '2025-04-21 17:37:44', 60.19, 'Antispasmodique oral', 1, 'non', '[]', '[]', '[]', NULL),
(77, 'PRIFINIUM BROMURE', 'Médicaments', 2020, 1, '2025-04-21 17:37:44', 100.49, 'Antispasmodique intestinal', 1212, 'non', '[]', '[]', '[]', NULL),
(78, 'TIEMONIUM METHYLSULFATE', 'Médicaments', 4320, 1, '2025-04-21 17:37:44', 21.74, 'Antispasmodique musculotrope', 2592, 'non', '[]', '[]', '[]', NULL),
(79, 'TIEMONIUM METHYLSULFATE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 53.47, 'Antispasmodique injectable', 1, 'non', '[]', '[]', '[]', NULL),
(80, 'TIEMONIUM METHYLSULFATE', 'Médicaments', 4, 1, '2025-04-21 17:37:44', 82.72, 'Antispasmodique oral', 2, 'non', '[]', '[]', '[]', NULL),
(81, 'TIEMONIUM METHYLSULFATE/NORAMIDOPYRINE', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 33.38, 'Antispasmodique combiné', 24, 'non', '[]', '[]', '[]', NULL),
(82, 'PHLOROGLUCINOL', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 16.17, 'Antispasmodique utérin', 24, 'non', '[]', '[]', '[]', NULL),
(83, 'PHLOROGLUCINOL', 'Médicaments', 5560, 1, '2025-04-21 17:37:44', 37.96, 'Antispasmodique général', 3336, 'non', '[]', '[]', '[]', NULL),
(84, 'PHLOROGLUCINOL', 'Médicaments', 40, 1, '2025-04-21 17:37:44', 0.00, 'Antispasmodique oral', 24, 'non', '[]', '[]', '[]', NULL),
(85, 'METOCLOPRAMIDE', 'Médicaments', 4592, 1, '2025-04-21 17:37:44', 5.49, 'Antiémétique', 2755, 'non', '[]', '[]', '[]', NULL),
(86, 'METOCLOPRAMIDE', 'Médicaments', 160, 1, '2025-04-21 17:37:44', 32.99, 'Antiémétique injectable', 96, 'non', '[]', '[]', '[]', NULL),
(87, 'TRIMEBUTINE', 'Médicaments', 80, 1, '2025-04-21 17:37:44', 0.00, 'Régulateur intestinal', 48, 'non', '[]', '[]', '[]', NULL),
(88, 'LOPERAMIDE', 'Médicaments', 78, 1, '2025-04-21 17:37:44', 11.38, 'Antidiarrhéique opioïde', 48, 'non', '[]', '[]', '[]', NULL),
(89, 'CITRATE DE BETAINE', 'Médicaments', 8, 1, '2025-04-21 17:37:44', 354.40, 'Hépatoprotecteur', 5, 'non', '[]', '[]', '[]', NULL),
(90, 'ORDINATEUR INDUSTRIEL', 'Matériel informatique', 50, 1, '2025-04-21 17:37:44', 1200.00, 'Ordinateur pour usage médical', 20, 'oui', '[]', '[]', '[]', NULL),
(91, 'IMPRIMANTE MÉDICALE', 'Impression médicale', 10, 1, '2025-04-21 17:37:44', 500.00, 'Imprimante pour dossiers médicaux', 5, 'oui', '[]', '[]', '[]', NULL),
(92, 'BISTOURI ÉLECTRIQUE', 'Instrumentation', 15, 1, '2025-04-21 17:37:44', 2500.00, 'Outil chirurgical de précision', 8, 'oui', '[]', '[]', '[]', NULL),
(93, 'DÉSINFECTANT SURFACE', 'Produits d\'entretien', 200, 1, '2025-04-21 17:37:44', 15.00, 'Désinfectant pour surfaces médicales', 50, 'non', '[]', '[]', '[]', NULL),
(94, 'LIT MÉDICAL', 'Mobilier médical', 8, 1, '2025-04-21 17:37:44', 3000.00, 'Lit réglable pour patients', 10, 'oui', '[]', '[]', '[]', NULL),
(95, 'SERINGUES JETABLES', 'Consommables', 1000, 1, '2025-04-21 17:37:44', 0.50, 'Seringues stériles 5ml', 200, 'non', '[]', '[]', '[]', NULL),
(96, 'STÉTHOSCOPE', 'Matériel médical', 29, 1, '2025-04-21 17:37:44', 80.00, 'Stéthoscope de diagnostic', 15, 'oui', '[]', '[]', '[]', NULL),
(97, 'CHAUSSURES MÉDICALES', 'Habillement', 100, 1, '2025-04-21 17:37:44', 45.00, 'Chaussures pour personnel médical', 20, 'non', '[]', '[]', '[]', NULL),
(98, 'PAPETERIE MÉDICALE', 'Papeterie', 500, 1, '2025-04-21 17:37:44', 2.00, 'Formulaires médicaux', 100, 'non', '[]', '[]', '[]', NULL),
(99, 'CÂBLES RÉSEAU', 'Matériel télé-informatique', 196, 1, '2025-04-21 17:37:44', 10.00, 'Câbles pour réseau médical', 50, 'oui', '[]', '[]', '[]', NULL),
(100, 'KIT DE SUTURE', 'Matériel médical', 150, 1, '2025-04-21 17:37:44', 25.00, 'Kit pour sutures chirurgicales', 30, 'oui', '[]', '[]', '[]', NULL),
(121, 'PROMETHAZINE', 'Médicaments', 170, 1, '2025-04-21 17:37:44', 4.75, 'Antihistaminique pour allergies', 0, 'non', '[]', '[]', '[]', NULL),
(196, 'THIOPENTHAL SODIQUE', 'Médicaments', 200, 1, '2025-04-21 17:37:44', 90.66, 'Barbiturique anesthésique', 120, 'non', '[]', '[]', '[]', NULL),
(222, 'ACIDE 4 HYDROXYBUTYRIQUE', '', 202, 1, '2025-06-18 15:17:23', 75.00, 'Médicament pour narcolepsie', 58, 'oui', '[\"488.28\",\"555.00\"]', '[\"2025-05-22 00:21:53\",\"2025-06-18 16:17:23\"]', '[96,192]', '[1,1]'),
(333, 'HALOTHANE', 'Médicaments', 20, 1, '2025-04-21 17:37:44', 1533.61, 'Anesthésique inhalatoire', 12, 'non', '[]', '[]', '[]', NULL),
(444, 'KETAMINE', 'Médicaments', 100, 1, '2025-04-21 17:37:44', 111.42, 'Anesthésique dissociatif', 60, 'non', '[]', '[]', '[]', NULL),
(555, 'PROPOFOL', 'Médicaments', 200, 1, '2025-04-21 17:37:44', 835.25, 'Anesthésique intraveineux', 120, 'non', '[]', '[]', '[]', NULL),
(755, 'THIOPENTHAL SODIQUE', 'Médicaments', 100, 1, '2025-04-21 17:37:44', 123.12, 'Barbiturique pour induction', 60, 'non', '[]', '[]', '[]', NULL),
(756, 'Moniteur de signes vitaux', 'Équipement', 3, 1, '2025-05-15 11:02:00', 2500.00, 'Appareil pour surveiller les paramètres vitaux', 5, 'oui', '[]', '[]', '[]', NULL),
(757, 'Paracétamol 500mg', 'Médicament', 1000, 1, '2025-05-15 11:02:00', 5.50, 'Analgésique et antipyrétique', 200, 'non', '[]', '[]', '[]', NULL),
(758, 'Bistouri électrique', 'Instrumentation', 15, 1, '2025-05-15 11:02:00', 2000.00, 'Outil chirurgical de précision', 8, 'oui', '[]', '[]', '[]', NULL),
(759, 'Lit médical réglable', 'Mobilier médical', 20, 1, '2025-05-15 11:02:00', 3000.00, 'Lit pour hospitalisation avec réglage électrique', 10, 'oui', '[]', '[]', '[]', NULL),
(760, 'Stéthoscope professionnel', 'Matériel médical', 30, 1, '2025-05-15 11:02:00', 80.00, 'Stéthoscope pour diagnostic médical', 15, 'oui', '[]', '[]', '[]', NULL),
(761, 'Scie à plâtre', 'Outillage médical', 5, 1, '2025-05-15 11:02:00', 150.00, 'Outil pour retirer les plâtres', 2, 'oui', '[]', '[]', '[]', NULL),
(762, 'Sonde urinaire', 'Accessoires médicale', 200, 1, '2025-05-15 11:02:00', 2.50, 'Sonde stérile pour cathétérisme', 50, 'oui', '[]', '[]', '[]', NULL),
(763, 'Bureau médical', 'Mobilier', 7, 1, '2025-05-15 11:02:00', 600.00, 'Bureau pour consultation médicale', 6, 'oui', '[]', '[]', '[]', NULL),
(764, 'Ordinateur médical', 'Matériel informatique', 25, 1, '2025-05-15 11:02:00', 1200.00, 'PC pour gestion des dossiers patients', 10, 'oui', '[]', '[]', '[]', NULL),
(765, 'Mixeur professionnel', 'Matériel de cuisine', 8, 1, '2025-05-15 11:02:00', 300.00, 'Mixeur pour préparation alimentaire hospitalière', 4, 'oui', '[]', '[]', '[]', NULL),
(766, 'Réfrigérateur médical', 'Électroménager', 10, 1, '2025-05-15 11:02:00', 1500.00, 'Réfrigérateur pour conservation des vaccins', 5, 'oui', '[]', '[]', '[]', NULL),
(767, 'Routeur médical', 'Matériel télé-informatique', 15, 1, '2025-05-15 11:02:00', 200.00, 'Routeur pour réseau médical sécurisé', 8, 'oui', '[]', '[]', '[]', NULL),
(768, 'Kit de vis chirurgicales', 'Pièces détachées', 100, 1, '2025-05-15 11:02:00', 50.00, 'Vis pour fixation orthopédique', 20, 'non', '[]', '[]', '[]', NULL),
(769, 'Clous de fixation', 'Quincaillerie', 500, 1, '2025-05-15 11:02:00', 0.50, 'Clous pour usage médical', 100, 'non', '[]', '[]', '[]', NULL),
(770, 'Seringues 5ml', 'Consommables', 2000, 1, '2025-05-15 11:02:00', 0.30, 'Seringues jetables stériles', 500, 'non', '[]', '[]', '[]', NULL),
(771, 'Amoxicilline 1g', 'Médicaments', 500, 1, '2025-05-15 11:02:00', 8.00, 'Antibiotique à large spectre', 100, 'non', '[]', '[]', '[]', NULL),
(772, 'Solution nutritive', 'Alimentations', 300, 1, '2025-05-15 11:02:00', 15.00, 'Solution pour nutrition entérale', 50, 'non', '[]', '[]', '[]', NULL),
(773, 'Clavier médical', 'Fournitures informatiques', 50, 1, '2025-05-15 11:02:00', 30.00, 'Clavier étanche pour usage médical', 10, 'non', '[]', '[]', '[]', NULL),
(774, 'Stylos médicaux', 'Fournitures de bureau', 1000, 1, '2025-05-15 11:02:00', 1.00, 'Stylos pour dossiers médicaux', 200, 'non', '[]', '[]', '[]', NULL),
(775, 'Désinfectant surface', 'Produits d\'entretien', 200, 1, '2025-05-15 11:02:00', 12.00, 'Désinfectant pour salles médicales', 50, 'non', '[]', '[]', '[]', NULL),
(776, 'Papier ordonnance', 'Papeterie', 5000, 1, '2025-05-15 11:02:00', 0.10, 'Papier pour ordonnances médicales', 1000, 'non', '[]', '[]', '[]', NULL),
(777, 'Imprimante ECG', 'Impression médicale', 0, 1, '2025-05-15 11:02:00', 1000.00, 'Imprimante pour électrocardiogrammes', 2, 'oui', '[]', '[]', '[]', NULL),
(778, 'Imprimante standard', 'Impression', 10, 1, '2025-05-15 11:02:00', 400.00, 'Imprimante pour documents administratifs', 5, 'non', '[]', '[]', '[]', NULL),
(779, 'Blouse médicale', 'Habillement', 150, 1, '2025-05-15 11:02:00', 25.00, 'Blouse pour personnel médical', 30, 'non', '[]', '[]', '[]', NULL),
(780, 'Draps médicaux', 'La literie', 200, 1, '2025-05-15 11:02:00', 20.00, 'Draps stériles pour lits médicaux', 50, 'non', '[]', '[]', '[]', NULL),
(781, 'Matériel divers', 'Autre', 90, 1, '2025-05-15 11:02:00', 10.00, 'Articles divers pour usage médical', 20, 'non', '[]', '[]', '[]', NULL),
(785, 'adaa', '', 917, 1, '2025-05-18 02:03:12', 5.00, '', 2, '', '[\"11\",\"11.00\",\"18.00\"]', '[\"2025-05-18 02:31:55\",\"2025-05-18 03:00:00\",\"2025-05-18 03:03:12\"]', '[14,14,29]', '[1,1,1]'),
(786, 'mouse shark r1', '', 56, 1, '2025-05-18 01:32:40', 15000.00, '', 2, '', '[\"15000\"]', '[\"2025-05-18 02:32:40\"]', '[66]', '[1]'),
(787, 'ad', 'Instrumentation', 22, 1, '2025-05-18 01:43:23', 12.00, '', 1, '', '[\"12\"]', '[\"2025-05-18 02:43:23\"]', '[22]', '[1]'),
(788, 'hello', 'Matériel informatique', 1, 1, '2025-05-22 01:22:13', 22.00, 'dsa', 1, '', '[\"22\"]', '[\"2025-05-22 02:22:13\"]', '[2]', '[\"1\"]'),
(789, 'new prod', 'Alimentations', 50, 1, '2025-06-03 17:13:07', 12.00, '', 1, 'non', '[12]', '[\"2025-06-03 18:13:07\"]', '[50]', '[]'),
(790, 'machmach', 'Vitamine B', 50, 1, '2025-06-03 21:00:49', 12.00, '', 1, 'non', '[12]', '[\"2025-06-03 22:00:49\"]', '[50]', '[]'),
(791, 'aee', 'Mobilier', 10, 1, '2025-06-03 21:07:28', 10.00, '', 0, '', '[\"10\"]', '[\"2025-06-03 22:07:28\"]', '[10]', '[\"1\"]'),
(792, 'jdid', 'Matériel de cuisine', 100, 1, '2025-06-03 21:09:28', 10.00, '', 1, '', '[\"10\"]', '[\"2025-06-03 22:09:28\"]', '[100]', '[\"1\"]'),
(793, 'hell', 'Médicament', 10, 1, '2025-06-03 21:10:04', 10.00, '', 0, '', '[\"10\"]', '[\"2025-06-03 22:10:04\"]', '[10]', '[\"1\"]'),
(794, 'new one', 'Mobilier', 10, 1, '2025-06-03 21:15:49', 10.00, '', 0, '', '[\"10\"]', '[\"2025-06-03 22:15:49\"]', '[10]', '[\"1\"]'),
(795, 'ball', 'Matériel télé-informatique', 155, 1, '2025-06-03 21:18:41', 10.00, '', 10, '', '[\"10\"]', '[\"2025-06-03 22:18:41\"]', '[155]', '[\"1\"]'),
(796, 'maa', 'Mobilier médical', 10, 1, '2025-06-03 21:21:44', 10.00, '', 0, 'oui', '[\"10\"]', '[\"2025-06-03 22:21:44\"]', '[10]', '[\"1\"]'),
(797, 'nb', 'Matériel de cuisine', 90, 1, '2025-06-03 21:23:54', 10.00, '', 0, 'oui', '[\"10\"]', '[\"2025-06-03 22:23:54\"]', '[100]', '[\"1\"]'),
(798, 'new produit 1', 'Médicament', 9, 1, '2025-06-03 21:39:12', 10.00, '', 0, 'non', '[10]', '[\"2025-06-03 22:39:12\"]', '[10]', '[]'),
(799, 'prds', 'Fournitures de bureau', 10, 1, '2025-06-03 21:41:53', 410.00, '', 0, 'non', '[410]', '[\"2025-06-03 22:41:53\"]', '[10]', '[]'),
(800, 'naaa', 'Fournitures informatiques', 10, 1, '2025-06-03 21:45:41', 11.00, '', 0, 'non', '[\"11\"]', '[\"2025-06-03 22:45:41\"]', '[10]', '[\"1\"]'),
(801, 'vitmine k', 'Médicament', 5, 1, '2025-06-03 21:47:46', 11.00, '', 0, 'non', '[\"11\"]', '[\"2025-06-03 22:47:46\"]', '[5]', '[\"1\"]'),
(802, 'ad', 'Électroménager', 996, 1, '2025-06-03 22:08:22', 10.00, '', 10, 'oui', '[\"10\"]', '[\"2025-06-03 23:08:22\"]', '[1010]', '[\"1\"]'),
(803, 'uuu', 'Consommables', 2, 1, '2025-06-03 22:09:13', 0.02, '', 1, 'non', '[\"0.02\"]', '[\"2025-06-03 23:09:13\"]', '[3]', '[\"1\"]'),
(804, 'pp', 'Quincaillerie', 101, 1, '2025-06-03 22:09:35', 111.00, '', 11, 'oui', '[\"111\"]', '[\"2025-06-03 23:09:35\"]', '[111]', '[\"1\"]'),
(811, 'ecran 291 puce', 'Materiel informatique', 47, 1, '2025-06-06 00:07:43', 12.00, '', 1, 'oui', '[12,\"12.00\",\"12.00\"]', '[\"2025-06-06 01:07:08\",\"2025-06-06 01:07:28\",\"2025-06-06 01:07:43\"]', '[15,15,30]', '[1,1,1]'),
(812, 'hada jdid', 'Mobilier medical', 48, 1, '2025-06-18 15:27:44', 88.00, '', 11, 'oui', '[10,\"10.00\",\"10.00\",\"2.00\",\"15.00\"]', '[\"2025-06-18 16:18:02\",\"2025-06-18 16:18:39\",\"2025-06-18 16:25:40\",\"2025-06-18 16:26:48\",\"2025-06-18 16:27:44\"]', '[10,10,15,15,45]', '[1,1,1,1,1]');

-- --------------------------------------------------------

--
-- Table structure for table `reforme`
--

CREATE TABLE `reforme` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_service` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_produit` int(11) NOT NULL,
  `id_reparation` int(11) DEFAULT NULL,
  `date_reforme` date NOT NULL,
  `numero_inventaire` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reforme`
--

INSERT INTO `reforme` (`id`, `id_service`, `id_user`, `id_produit`, `id_reparation`, `date_reforme`, `numero_inventaire`, `created_at`) VALUES
(1, 9, 43, 804, 4, '2025-06-14', '8', '2025-06-14 13:40:22'),
(2, 9, 43, 811, 5, '2025-06-14', '101', '2025-06-14 13:40:24'),
(3, 9, 43, 777, 8, '2025-06-14', '13', '2025-06-14 18:26:32'),
(4, 9, 43, 7, 11, '2025-06-14', '22', '2025-06-14 18:51:43'),
(5, 9, 43, 763, 12, '2025-06-14', '1', '2025-06-14 19:04:31');

-- --------------------------------------------------------

--
-- Table structure for table `reparations`
--

CREATE TABLE `reparations` (
  `id` int(11) NOT NULL,
  `id_produit` int(11) DEFAULT NULL,
  `id_service` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `statut` enum('en_attente','en_cours','terminee','rejected','non_reperable') DEFAULT 'en_attente',
  `date_signalement` timestamp NOT NULL DEFAULT current_timestamp(),
  `raison_refus` text DEFAULT NULL,
  `reforme` tinyint(4) NOT NULL DEFAULT 0,
  `id_entreprise` int(11) DEFAULT NULL,
  `numero_inventaire` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reparations`
--

INSERT INTO `reparations` (`id`, `id_produit`, `id_service`, `id_user`, `description`, `statut`, `date_signalement`, `raison_refus`, `reforme`, `id_entreprise`, `numero_inventaire`) VALUES
(1, 7, 9, 43, '', 'terminee', '2025-06-14 13:39:15', NULL, 0, NULL, 20),
(2, 777, 9, 43, '', 'terminee', '2025-06-14 13:39:15', NULL, 0, 1, 15),
(3, 763, 9, 43, '', 'rejected', '2025-06-14 13:39:15', 'hakak', 0, NULL, 2),
(4, 804, 9, 43, '', 'non_reperable', '2025-06-14 13:39:15', NULL, 1, NULL, 8),
(5, 811, 9, 43, '', 'non_reperable', '2025-06-14 13:39:15', NULL, 1, NULL, 101),
(6, 756, 9, 43, '', 'en_cours', '2025-06-14 13:39:15', NULL, 0, NULL, 102),
(7, 777, 9, 43, '', 'en_attente', '2025-06-14 18:24:06', NULL, 0, NULL, 14),
(8, 777, 9, 43, '', 'non_reperable', '2025-06-14 18:24:16', NULL, 1, NULL, 13),
(9, 804, 9, 43, '', 'terminee', '2025-06-14 18:24:16', NULL, 0, NULL, 8),
(10, 777, 9, 43, '', 'rejected', '2025-06-14 18:26:18', '11', 0, NULL, 13),
(11, 7, 9, 43, '', 'non_reperable', '2025-06-14 18:51:08', NULL, 1, NULL, 22),
(12, 763, 9, 43, '', 'non_reperable', '2025-06-14 19:04:22', NULL, 1, NULL, 1),
(13, 7, 9, 43, '', 'en_cours', '2025-06-14 19:06:21', NULL, 0, NULL, 27),
(14, 777, 9, 43, '', 'en_attente', '2025-06-14 19:06:21', NULL, 0, NULL, 15),
(15, 763, 9, 43, '', 'rejected', '2025-06-14 19:06:21', '3', 0, NULL, 4);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `nom_service` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `id_chef_service` int(11) DEFAULT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'active' COMMENT 'Service status (active/inactive)'
) ;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `nom_service`, `description`, `id_chef_service`, `status`) VALUES
(1, 'dadad', NULL, 2, 'active'),
(4, 'New', NULL, 44, 'active'),
(5, 'asd', NULL, 15, 'active'),
(9, 'service1', NULL, 21, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('admin','chefservice','econom','secretaire','maintenance','user') NOT NULL DEFAULT 'user',
  `permissions` text DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `service_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nom`, `email`, `mot_de_passe`, `role`, `permissions`, `date_creation`, `service_id`) VALUES
(2, 'ghrici', 'ghrici@gmail.com', '$2y$10$eCR9j3lRmDf56WiDGnpwm.Ode0faO48jrS12rOW5T3C5SpgvB7uti', 'chefservice', 'manage_services', '2025-04-21 16:47:36', NULL),
(8, 'yacine', 'yacine@gmail.com', '$2y$10$Y890nuKcDlAZW2ulRUzL6.OvYBNTAAi7GtBNKxJG6SPojfgnjE9am', 'chefservice', 'manage_services,manage_commands,etat_impression', '2025-05-14 13:14:46', NULL),
(12, 'Ingénieur de maintenance', 'i@gmail.com', '$2y$10$1ZOB3SnJG8E6jcbKhsUNsufRSiD7pwnuyN9LgUdLy5FstQCpw/ZZm', 'maintenance', 'etat_impression', '2025-05-14 13:41:36', NULL),
(13, 'hello', 'hello@gmail.com', '$2y$10$llhzGgR.6AX3PFwWIHREAu1QorJgMdChYCYbOZL04VF/XS/9OfsE6', 'admin', 'manage_commands', '2025-05-14 14:26:26', NULL),
(14, 'user', 'user@gmail.com', '$2y$10$/9SmBZqWf7aKQV2D5Xgqv.qMIdgP0gt8UGuwz5EgSNStQcTlyJyAC', 'admin', 'manage_users', '2025-05-14 14:35:01', NULL),
(15, 'Ingénieur de maintenance', 'm@gmail.com', '$2y$10$Bh.rffb9uFE4jI.3bGT1CeIVT6WfTE2a.Ns4gJf1elPMy.pp4qCfS', 'maintenance', 'etat_impression,etat_reparation,statique', '2025-05-14 15:03:50', NULL),
(19, 'user', 'admizn@gmail.com', '$2y$10$.uwV3VDDNie6Oe7G/NiIDO2EaQBXRgzNUipzFbtvWlPwmZtGrM0EW', '', 'manage_users,manage_commands', '2025-05-14 18:53:11', NULL),
(21, 'hello', 'd@gmail.com', '$2y$10$uKdty1aofFf9ayvGCzNfhefAzPRdo6oDUDPRu8vu8zvGyfQzt4OUG', '', 'manage_users', '2025-05-14 19:00:27', NULL),
(40, 'É', 'econeeom@gmail.com', '$2y$10$i9LSss8A0SxlWj0fJV26TeDGQ5m91tiHhSSq8kiJBG2NF3P2Fyjt6', 'econom', 'manage_fournisseurs,manage_commands,etat_impression', '2025-05-16 14:18:49', NULL),
(43, 'Admin principal', 'admin@gmail.com', '$2y$10$.RM3TEmZQkcO3ZGp.ghFN.0kjt25lTtVUFsoedtFhXKJHilCHgewC', 'admin', 'manage_users,manage_products,manage_inventory,statique,manage_consoumation,make_commands,report_repairr,manage_fournisseurs,manage_commands,etat_impression,manage_services,etat_reparation,', '2025-05-16 14:55:50', NULL),
(44, 'Chef de service principal', 'chefservice@gmail.com', '$2y$10$.RM3TEmZQkcO3ZGp.ghFN.0kjt25lTtVUFsoedtFhXKJHilCHgewC', 'chefservice', 'make_commands,report_repairr', '2025-05-16 14:55:50', NULL),
(45, 'Économe principal', 'econom@gmail.com', '$2y$10$.RM3TEmZQkcO3ZGp.ghFN.0kjt25lTtVUFsoedtFhXKJHilCHgewC', 'econom', 'manage_fournisseurs,manage_commands,etat_impression,manage_services,statique', '2025-05-16 14:55:50', NULL),
(46, 'Secrétaire principal', 'sec@gmail.com', '$2y$10$.RM3TEmZQkcO3ZGp.ghFN.0kjt25lTtVUFsoedtFhXKJHilCHgewC', 'secretaire', 'etat_impression', '2025-05-16 14:55:50', NULL),
(47, 'Agent de maintenance principal', 'ing@gmail.com', '$2y$10$.RM3TEmZQkcO3ZGp.ghFN.0kjt25lTtVUFsoedtFhXKJHilCHgewC', 'maintenance', 'etat_reparation', '2025-05-16 14:55:50', NULL),
(48, 'Chef', 'cc@gmail.com', '$2y$10$bJsR7Hwe2udeQS3DiQTol.JImDW7XOLNYGoN32ufF4qe6IsbTjNUO', '', 'manage_services,make_commands,report_repairr', '2025-05-18 01:53:39', NULL),
(49, 'adzzzzz', 'ass@g.com', '$2y$10$PuIDHKrPzo6s34bRx8HM9u0aqRe0iOqQZ/d7LgH1fNMNJsQrnpqTy', '', 'manage_users,manage_products,manage_inventory', '2025-05-22 00:13:38', NULL),
(51, 'user', 'usert@gmail.com', '$2y$10$KfXs/R8sSwjFeXe6TDSiL.sj6aDSVoB4fokoVzQkf8FG5X7lU6n8S', 'user', 'manage_commands,make_commands,etat_impression', '2025-05-29 15:25:47', NULL),
(52, 'ay', 'yy@gmail.com', '$2y$10$leQK3icFME6lct/yrN3AmODzqgT7Njsm.gQ/MxnGjeHNUYNmCTWEy', 'user', 'manage_consoumation,make_commands', '2025-05-31 15:14:36', NULL),
(53, 'new', 'new@gmail.com', '$2y$10$fSFcXWJBnruN88/5R/X/I.a4Z6XXlnja1RNrBi0KW9yln/SbbNXEK', 'user', 'manage_products,manage_commands,make_commands', '2025-05-31 21:44:22', NULL),
(54, 'chef service12', 'chefservice1@gmail.com', '$2y$10$uUka4DJwDYn3YuD2QEv1R.5dTNJk9QArmYbJWB4Sle7WmgbFiSUwG', 'user', 'manage_services', '2025-06-05 19:06:00', NULL),
(55, 'Test Name', 'test@example.com', '$2y$10$ge1m050gg2VnOvWfvBfTE.Vmn3WIZ1.pS3GoYUyTKHrgRzOJF52Ce', 'user', 'manage_products', '2025-06-20 16:56:30', NULL),
(56, 'hello', 'e@gmail.com', '$2y$10$oQrH1QDHjvklzlfHhDLZduknumNwfRSmOK9UiBRVrKhQEv3Cu4MXa', 'user', 'manage_commands', '2025-06-20 17:04:17', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_service` (`id_service`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `fk_chef_service` (`id_chef_service`);

--
-- Indexes for table `commande_details`
--
ALTER TABLE `commande_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_commande` (`id_commande`),
  ADD KEY `id_produit` (`id_produit`);

--
-- Indexes for table `entreprises`
--
ALTER TABLE `entreprises`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_reparation` (`id_reparation`);

--
-- Indexes for table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_email` (`email`),
  ADD UNIQUE KEY `unique_contact` (`contact`);

--
-- Indexes for table `inventory_sequence`
--
ALTER TABLE `inventory_sequence`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_inventory_items`
--
ALTER TABLE `product_inventory_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_number` (`inventory_number`),
  ADD KEY `idx_product_inventory` (`product_id`,`status`),
  ADD KEY `fk_inventory_command` (`command_id`);

--
-- Indexes for table `produits`
--
ALTER TABLE `produits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_fournisseur` (`id_fournisseur`);

--
-- Indexes for table `reforme`
--
ALTER TABLE `reforme`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reforme_service` (`id_service`),
  ADD KEY `idx_reforme_user` (`id_user`),
  ADD KEY `idx_reforme_produit` (`id_produit`),
  ADD KEY `idx_reforme_reparation` (`id_reparation`),
  ADD KEY `idx_reforme_inventaire` (`numero_inventaire`);

--
-- Indexes for table `reparations`
--
ALTER TABLE `reparations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_produit` (`id_produit`),
  ADD KEY `id_service` (`id_service`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `fk_reparation_entreprise` (`id_entreprise`),
  ADD KEY `fk_reparations_inventory` (`numero_inventaire`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_service` (`service_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `commandes`
--
ALTER TABLE `commandes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `commande_details`
--
ALTER TABLE `commande_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `entreprises`
--
ALTER TABLE `entreprises`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `inventory_sequence`
--
ALTER TABLE `inventory_sequence`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `product_inventory_items`
--
ALTER TABLE `product_inventory_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `produits`
--
ALTER TABLE `produits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=813;

--
-- AUTO_INCREMENT for table `reforme`
--
ALTER TABLE `reforme`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `reparations`
--
ALTER TABLE `reparations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `commandes`
--
ALTER TABLE `commandes`
  ADD CONSTRAINT `commandes_ibfk_1` FOREIGN KEY (`id_service`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commandes_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_chef_service` FOREIGN KEY (`id_chef_service`) REFERENCES `users` (`id`);

--
-- Constraints for table `commande_details`
--
ALTER TABLE `commande_details`
  ADD CONSTRAINT `commande_details_ibfk_1` FOREIGN KEY (`id_commande`) REFERENCES `commandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commande_details_ibfk_2` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `entreprises`
--
ALTER TABLE `entreprises`
  ADD CONSTRAINT `entreprises_ibfk_1` FOREIGN KEY (`id_reparation`) REFERENCES `reparations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_inventory_items`
--
ALTER TABLE `product_inventory_items`
  ADD CONSTRAINT `fk_inventory_command` FOREIGN KEY (`command_id`) REFERENCES `commandes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_inventory_items_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `produits` (`id`);

--
-- Constraints for table `produits`
--
ALTER TABLE `produits`
  ADD CONSTRAINT `produits_ibfk_1` FOREIGN KEY (`id_fournisseur`) REFERENCES `fournisseurs` (`id`);

--
-- Constraints for table `reforme`
--
ALTER TABLE `reforme`
  ADD CONSTRAINT `fk_reforme_produit` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reforme_reparation` FOREIGN KEY (`id_reparation`) REFERENCES `reparations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reforme_service` FOREIGN KEY (`id_service`) REFERENCES `services` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reforme_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `reparations`
--
ALTER TABLE `reparations`
  ADD CONSTRAINT `fk_reparation_entreprise` FOREIGN KEY (`id_entreprise`) REFERENCES `entreprises` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reparations_inventory` FOREIGN KEY (`numero_inventaire`) REFERENCES `product_inventory_items` (`inventory_number`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `reparations_ibfk_1` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id`),
  ADD CONSTRAINT `reparations_ibfk_2` FOREIGN KEY (`id_service`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reparations_ibfk_3` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
