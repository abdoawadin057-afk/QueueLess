-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 10:18 PM
-- Server version: 10.11.20-MariaDB
-- PHP Version: 8.6.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `queueless_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int(11) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `name_ar` varchar(100) NOT NULL,
  `departments` varchar(255) NOT NULL,
  `avg_wait_min` int(11) NOT NULL DEFAULT 10,
  `image_path` varchar(255) NOT NULL,
  `cta_label` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `slug`, `name_en`, `name_ar`, `departments`, `avg_wait_min`, `image_path`, `cta_label`) VALUES
(1, 'gov', 'Government Department', 'مصلحة حكومية', 'Sections: Inquiries, Official Papers, Payment', 12, 'assets/places/gov.png', 'Reservation at a government office'),
(2, 'bank', 'Bank', 'بنك', 'Departments: Customer Service, Treasury, Loans', 6, 'assets/places/bank.png', 'Bank reservation'),
(3, 'clinic', 'Clinic', 'عيادة', 'Categories: General List, Analysis, Follow-up', 10, 'assets/places/clinic.png', 'Reservation at a clinic'),
(4, 'hospital', 'Hospital', 'مستشفى', 'Departments: Emergency, Internal Medicine, Dentistry', 8, 'assets/places/hospital.png', 'Hospital reservation');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL DEFAULT 1,
  `department` varchar(100) NOT NULL DEFAULT '',
  `ticket_code` varchar(30) NOT NULL DEFAULT '',
  `name` varchar(100) NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `status` varchar(20) NOT NULL DEFAULT 'waiting',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `called_at` datetime DEFAULT NULL,
  `finished_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `location_id`, `department`, `ticket_code`, `name`, `priority`, `status`, `created_at`, `called_at`, `finished_at`) VALUES
(3, 2, 'البطاقات', 'BAN-0003', 'admin', 'emergency', 'waiting', '2026-12-18 23:08:08', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
