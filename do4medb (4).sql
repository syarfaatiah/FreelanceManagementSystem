-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 25, 2026 at 04:36 PM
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
-- Database: `do4medb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` char(5) NOT NULL,
  `admin_name` varchar(50) NOT NULL,
  `admin_email` varchar(50) NOT NULL,
  `admin_password` varchar(255) NOT NULL,
  `admin_role` enum('Master','Staff') NOT NULL DEFAULT 'Staff'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `admin_name`, `admin_email`, `admin_password`, `admin_role`) VALUES
('A0001', 'Admin Do4Me', 'admin@do4me.com', 'Admin123', 'Master');

-- --------------------------------------------------------

--
-- Table structure for table `client`
--

CREATE TABLE `client` (
  `client_id` char(5) NOT NULL,
  `total_spent` decimal(10,2) DEFAULT 0.00,
  `order_count` int(11) DEFAULT 0,
  `saved_freelancer` varchar(255) DEFAULT NULL,
  `user_id` char(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `client`
--

INSERT INTO `client` (`client_id`, `total_spent`, `order_count`, `saved_freelancer`, `user_id`) VALUES
('C0002', 813.75, 10, 'F0001,F0005', 'U0003'),
('C0003', 0.00, 0, NULL, 'U0022'),
('C0006', 0.00, 0, NULL, 'U0025'),
('C0007', 0.00, 0, 'F0002', 'U0026');


-- --------------------------------------------------------

--
-- Table structure for table `freelancer`
--

CREATE TABLE `freelancer` (
  `freelancer_id` char(5) NOT NULL,
  `freelancer_fullName` varchar(50) NOT NULL,
  `professional_title` varchar(50) DEFAULT NULL,
  `freelancer_bio` varchar(255) DEFAULT NULL,
  `total_earning` decimal(10,2) DEFAULT 0.00,
  `completed_order` int(11) DEFAULT 0,
  `success_rate` decimal(3,2) DEFAULT 0.00,
  `freelancer_bankName` varchar(50) DEFAULT NULL,
  `acc_number` varchar(20) DEFAULT NULL,
  `profile_views` int(11) DEFAULT 0,
  `user_id` char(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `freelancer`
--

INSERT INTO `freelancer` (`freelancer_id`, `freelancer_fullName`, `professional_title`, `freelancer_bio`, `total_earning`, `completed_order`, `success_rate`, `freelancer_bankName`, `acc_number`, `profile_views`, `user_id`) VALUES
('F0002', 'Arjun Patel', 'Cartoon Illustrator', 'Hello everyone!\r\n\r\nI will help you with a cartoon illustration or a character for your book, printed design, logo, t-shirt, website or advertisement. The picture will be funny and emotional.', 0.00, 0, 1.00, 'RHB Bank', '123456789101112', 53, 'U0009'),
('F0003', 'Emma Rara', 'Professional Marketer', 'I am a 28-year old professional marketer, 6-figure entrepreneur, and mentor. I specialize in graphic design, and social media advertising.\r\n\r\nI am open to any gig that lets me be creative and grow your biz! Let&#039;s get to work!', 0.00, 0, 1.00, 'Maybank', '111112223344566', 10, 'U0010'),
('F0004', 'Amir Hakim', 'Mobile Application Consultant', 'We are a premiere digital innovation agency based in Kuala Lumpur,Malaysia. We\r\nhave been building award winning mobile applications for startups, and enterprise clients\r\nsince 2014.', 0.00, 0, 1.00, 'Maybank', '111112223344566', 11, 'U0011'),
('F0005', 'Raj Kumar', 'Social media video editor', 'I help business owners and founders scale their companies through social media. This is not casual editing. We focus on strategy &amp;amp; positioning. Knowing what to post &amp;amp; why is the real value.', 0.00, 0, 1.00, 'CIMB bank', '111112223344566', 25, 'U0012'),
('F0006', 'Nurul Huda', 'Translator', 'a certified English-to-Arabic translator, Arabic voiceover artist, and content writer, as well as a proud mom of two beautiful girls ♥♥. With over 🔟 years of experience, 6,000+ completed orders, and 1,000+ satisfied clients, I stand out from the competiti', 0.00, 0, 1.00, 'Maybank', '13884873875988277', 4, 'U0013'),
('F0007', 'Wong Kai Xin', 'Audio Mastering engineering', 'You didn’t start a podcast to become an audio engineer. I take your raw recordings and turn them into polished, publish-ready episodes so you can stay in your zone. 🎚️ Clean edits 🎵 Music + intros 📦 Delivery on time, every time Over two decades in media. ', 0.00, 0, 1.00, 'Bank Rakyat', '112339874839028', 2, 'U0014'),
('F0008', 'Lee Chun', 'Agency expert', 'Agency expert (software house team) Professional services WIX website development\r\nEssay writing and editing Thesis (SPSS analysis,r studio/) Dissertation research project\r\nanalysis PPT, pitch Deck Report apa mla Assignment', 0.00, 0, 1.00, 'Bank Islam', '7282682927292', 1, 'U0015'),
('F0009', 'Michelle Tan', 'Photogropher &amp; Photo Editor', 'I&#039;m Michelle, a professional wedding photo editor with 8+ years of experience and 2,000+ successfully completed projects. I help wedding photographers save time by delivering consistent, high-quality edits that match their style and workflow.', 0.00, 0, 1.00, 'Maybank', '88979871398716', 1, 'U0016'),
('F0010', 'Syafiqah Suhaimi', 'Mathematics Tutor', 'Dedicated tutor with years of experience helping students improve academic performance through personalized learning.', 0.00, 0, 1.00, 'Maybank', '111829383028383', 3, 'U0017'),
('F0011', 'Putri Amanda', 'Business Contract Review', 'Reliable virtual assistant offering administrative support, scheduling, data entry, and customer communication services.', 0.00, 0, 1.00, 'Bank Rakyat', '439258385201594', 3, 'U0018'),
('F0012', 'Farah Nabila', 'Virtual Assistant Support', 'Reliable virtual assistant offering administrative support, scheduling, data entry, and customer communication services.', 0.00, 0, 1.00, 'CIMB bank', '123409875436853', 1, 'U0019'),
('F0013', 'Ng Wei Ming', 'AutoCAD House Plan Design', 'Engineering professional experienced in AutoCAD drafting, architectural planning, and technical design solutions.', 0.00, 0, 1.00, 'Hong Leong Bank', '573328956482317', 4, 'U0020');


-- --------------------------------------------------------

--
-- Table structure for table `message`
--

CREATE TABLE `message` (
  `message_id` char(5) NOT NULL,
  `message_content` varchar(1000) NOT NULL,
  `time` datetime NOT NULL DEFAULT current_timestamp(),
  `message_isRead` tinyint(1) DEFAULT 0,
  `client_id` char(5) NOT NULL,
  `freelancer_id` char(5) NOT NULL,
  `sender_type` enum('client','freelancer') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `message`
--

INSERT INTO `message` (`message_id`, `message_content`, `time`, `message_isRead`, `client_id`, `freelancer_id`, `sender_type`) VALUES
('M0022', 'Hi,are you still available?', '2026-06-10 10:01:16', 1, 'C0002', 'F0004', 'client'),
('M0023', 'yes', '2026-06-10 10:01:43', 0, 'C0002', 'F0004', 'freelancer'),
('M0024', 'FILE:uploads/chat/chat_6a28c5a00508a9.31701422.png|Screenshot 2026-06-09 222942.png', '2026-06-10 10:02:08', 0, 'C0002', 'F0004', 'freelancer'),
('M0030', 'Hi', '2026-06-11 11:52:56', 1, 'C0006', 'F0002', 'client'),
('M0031', 'hello', '2026-06-11 11:53:08', 1, 'C0006', 'F0002', 'freelancer'),
('M0032', 'I want to ask something', '2026-06-11 11:53:24', 1, 'C0006', 'F0002', 'client'),
('M0033', 'About what?', '2026-06-11 11:53:34', 1, 'C0006', 'F0002', 'freelancer'),
('M0034', 'nothing', '2026-06-11 11:53:45', 1, 'C0006', 'F0002', 'client'),
('M0035', 'Hi do you available on 1 july ?', '2026-06-11 14:28:01', 1, 'C0007', 'F0002', 'client'),
('M0036', 'Yes', '2026-06-11 14:28:15', 1, 'C0007', 'F0002', 'freelancer'),
('M0037', 'Can you draw this picture ?', '2026-06-11 14:28:29', 1, 'C0007', 'F0002', 'client'),
('M0038', 'FILE:uploads/chat/chat_6a2a559ad2d7f6.05895283.jpg|chat.jpg', '2026-06-11 14:28:42', 1, 'C0007', 'F0002', 'client'),
('M0039', 'yes sure', '2026-06-11 14:28:52', 1, 'C0007', 'F0002', 'freelancer'),
('M0040', 'Hi Amir', '2026-06-12 21:53:50', 1, 'C0007', 'F0004', 'client'),
('M0041', 'How are you', '2026-06-12 21:54:05', 1, 'C0007', 'F0004', 'client'),
('M0042', 'Im fine', '2026-06-12 21:54:17', 1, 'C0007', 'F0004', 'freelancer'),
('M0043', 'wow', '2026-06-12 21:54:23', 1, 'C0007', 'F0004', 'client');


-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `order_id` char(5) NOT NULL,
  `order_title` varchar(50) NOT NULL,
  `order_price` decimal(10,2) NOT NULL,
  `order_status` enum('Pending','In Progress','Delivered','Completed','Cancelled','Cancel Requested') NOT NULL,
  `order_subtotal` decimal(10,2) NOT NULL,
  `service_fee` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('Online Banking (FPX)','Credit/Debit Card') NOT NULL,
  `bank_name` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `client_id` char(5) NOT NULL,
  `freelancer_id` char(5) NOT NULL,
  `service_id` char(5) DEFAULT NULL,
  `cancel_reason` text DEFAULT NULL,
  `review_submitted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`order_id`, `order_title`, `order_price`, `order_status`, `order_subtotal`, `service_fee`, `total_amount`, `payment_method`, `bank_name`, `created_at`, `client_id`, `freelancer_id`, `service_id`, `cancel_reason`, `review_submitted`) VALUES
('O0012', '', 26.25, 'Completed', 25.00, 1.25, 26.25, '', 'Affin Bank', '2026-06-09 17:54:16', 'C0002', 'F0006', 'S0010', NULL, 0),
('O0013', '', 52.50, 'Completed', 50.00, 2.50, 52.50, '', 'Public Bank', '2026-06-09 18:22:38', 'C0002', 'F0002', 'S0002', NULL, 0),
('O0015', '', 26.25, 'Completed', 25.00, 1.25, 26.25, '', 'Alliance Bank', '2026-06-10 05:29:35', 'C0002', 'F0006', 'S0010', NULL, 0),
('O0016', '', 472.50, 'Completed', 450.00, 22.50, 472.50, '', 'Bank Muamalat', '2026-06-10 05:30:02', 'C0002', 'F0004', 'S0005', NULL, 0),
('O0017', '', 31.50, 'Completed', 30.00, 1.50, 31.50, '', 'HSBC Bank', '2026-06-10 07:30:46', 'C0002', 'F0002', 'S0001', NULL, 0),
('O0018', '', 52.50, 'Completed', 50.00, 2.50, 52.50, '', 'HSBC Bank', '2026-06-10 08:40:26', 'C0002', 'F0002', 'S0002', NULL, 0),
('O0019', '', 52.50, 'Completed', 50.00, 2.50, 52.50, '', 'HSBC Bank', '2026-06-10 09:11:54', 'C0002', 'F0002', 'S0002', NULL, 0),
('O0020', '', 262.50, 'Completed', 250.00, 12.50, 262.50, '', 'Agro Bank', '2026-06-10 12:11:58', 'C0002', 'F0005', 'S0008', NULL, 0),
('O0021', '', 330.75, 'Completed', 315.00, 15.75, 330.75, '', 'Am Bank', '2026-06-10 12:29:44', 'C0002', 'F0005', 'S0007', NULL, 0),
('O0022', '', 262.50, 'Completed', 250.00, 12.50, 262.50, '', '', '2026-06-10 12:32:26', 'C0002', 'F0005', 'S0008', NULL, 0),
('O0024', '', 157.50, 'Completed', 150.00, 7.50, 157.50, '', '', '2026-06-10 12:43:33', 'C0002', 'F0003', 'S0004', NULL, 0),
('O0025', '', 472.50, 'Completed', 450.00, 22.50, 472.50, '', 'Bank Simpanan Nasional', '2026-06-10 12:48:55', 'C0002', 'F0004', 'S0005', NULL, 0),
('O0026', '', 31.50, 'Completed', 30.00, 1.50, 31.50, '', 'Affin Bank', '2026-06-10 12:49:58', 'C0002', 'F0002', 'S0001', NULL, 0),
('O0027', '', 31.50, 'Completed', 30.00, 1.50, 31.50, '', 'Bank Muamalat', '2026-06-10 13:49:13', 'C0002', 'F0002', 'S0001', NULL, 0),
('O0028', '', 31.50, 'Completed', 30.00, 1.50, 31.50, '', 'Public Bank', '2026-06-10 13:50:32', 'C0002', 'F0002', 'S0001', NULL, 0),
('O0029', '', 330.75, 'Completed', 315.00, 15.75, 330.75, '', 'Agro Bank', '2026-06-10 14:03:57', 'C0002', 'F0005', 'S0007', NULL, 0),
('O0030', '', 315.00, 'Completed', 300.00, 15.00, 315.00, '', 'HSBC Bank', '2026-06-10 14:07:48', 'C0002', 'F0003', 'S0003', NULL, 0),
('O0032', '', 157.50, 'Completed', 150.00, 7.50, 157.50, '', 'Bank Muamalat', '2026-06-10 17:49:27', 'C0002', 'F0003', 'S0004', NULL, 0),
('O0033', '', 31.50, 'Completed', 30.00, 1.50, 31.50, '', 'HSBC Bank', '2026-06-10 17:57:55', 'C0003', 'F0002', 'S0001', NULL, 0),
('O0034', '', 472.50, 'Completed', 450.00, 22.50, 472.50, '', 'Agro Bank', '2026-06-10 17:59:18', 'C0003', 'F0004', 'S0005', NULL, 0),
('O0043', '', 367.50, 'Completed', 350.00, 17.50, 367.50, '', 'Bank Muamalat', '2026-06-11 05:16:10', 'C0006', 'F0004', 'S0006', NULL, 0),
('O0044', '', 315.00, 'Completed', 300.00, 15.00, 315.00, '', 'HSBC Bank', '2026-06-11 05:17:44', 'C0006', 'F0003', 'S0003', NULL, 0),
('O0045', '', 52.50, 'Completed', 50.00, 2.50, 52.50, '', 'Bank Muamalat', '2026-06-11 08:29:49', 'C0007', 'F0002', 'S0002', NULL, 0),
('O0046', '', 52.50, 'Completed', 50.00, 2.50, 52.50, '', '', '2026-06-11 08:30:48', 'C0007', 'F0002', 'S0002', NULL, 0),
('O0047', '', 52.50, 'Completed', 50.00, 2.50, 52.50, '', 'Alliance Bank', '2026-06-11 08:32:40', 'C0007', 'F0002', 'S0002', NULL, 0),
('O0048', '', 52.50, 'Completed', 50.00, 2.50, 52.50, '', 'Alliance Bank', '2026-06-11 08:35:29', 'C0007', 'F0002', 'S0002', NULL, 0),
('O0049', '', 472.50, 'Completed', 450.00, 22.50, 472.50, '', 'Bank Rakyat', '2026-06-12 20:59:09', 'C0007', 'F0004', 'S0005', NULL, 0),
('O0050', '', 472.50, 'Completed', 450.00, 22.50, 472.50, '', 'Maybank2u', '2026-06-12 21:17:10', 'C0007', 'F0004', 'S0005', NULL, 0),
('O0051', '', 31.50, 'Completed', 30.00, 1.50, 31.50, '', 'Agro Bank', '2026-06-25 22:26:28', 'C0002', 'F0002', 'S0001', NULL, 0);


-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` char(5) NOT NULL,
  `token` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(15, 'U0012', '447700bc1e7bfff87a40474646724a0dce816e6f891a5666bac6b74831e16a8f', '2026-06-11 10:53:02', '2026-06-11 01:53:02'),
(19, 'U0003', '9dca5c507ca9067265d90a8242dec71f2f6b1cdbe95b99b62711791befe56c15', '2026-06-25 23:26:04', '2026-06-25 14:26:04');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` char(5) NOT NULL,
  `order_id` char(5) NOT NULL,
  `client_id` char(5) NOT NULL,
  `freelancer_id` char(5) NOT NULL,
  `service_id` char(5) DEFAULT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_status` enum('Pending','Available','Withdraw Requested','Paid') DEFAULT NULL,
  `payment_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `order_id`, `client_id`, `freelancer_id`, `service_id`, `payment_amount`, `payment_status`, `payment_date`) VALUES
('P0002', 'O0017', 'C0002', 'F0002', 'S0001', 30.00, 'Pending', '2026-06-10 07:31:09'),
('P0003', 'O0018', 'C0002', 'F0002', 'S0002', 50.00, 'Pending', '2026-06-10 08:40:41'),
('P0004', 'O0020', 'C0002', 'F0005', 'S0008', 250.00, 'Pending', '2026-06-10 12:12:45'),
('P0005', 'O0019', 'C0002', 'F0002', 'S0002', 50.00, 'Pending', '2026-06-10 12:28:45'),
('P0006', 'O0022', 'C0002', 'F0005', 'S0008', 250.00, 'Pending', '2026-06-10 12:32:53'),
('P0007', 'O0024', 'C0002', 'F0003', 'S0004', 150.00, 'Pending', '2026-06-10 12:44:23'),
('P0008', 'O0028', 'C0002', 'F0002', 'S0001', 30.00, 'Pending', '2026-06-10 14:06:31'),
('P0010', 'O0032', 'C0002', 'F0003', 'S0004', 150.00, 'Pending', '2026-06-10 17:50:00'),
('P0011', 'O0034', 'C0003', 'F0004', 'S0005', 450.00, 'Pending', '2026-06-10 18:00:17'),
('P0012', 'O0044', 'C0006', 'F0003', 'S0003', 300.00, 'Pending', '2026-06-11 05:19:27'),
('P0013', 'O0046', 'C0007', 'F0002', 'S0002', 50.00, 'Pending', '2026-06-11 08:32:07'),
('P0014', 'O0047', 'C0007', 'F0002', 'S0002', 50.00, 'Pending', '2026-06-11 08:32:58'),
('P0015', 'O0048', 'C0007', 'F0002', 'S0002', 50.00, 'Pending', '2026-06-11 08:35:37'),
('P0016', 'O0049', 'C0007', 'F0004', 'S0005', 450.00, 'Pending', '2026-06-12 21:41:37'),
('P0017', 'O0050', 'C0007', 'F0004', 'S0005', 450.00, 'Pending', '2026-06-12 21:49:36'),
('P0018', 'O0051', 'C0002', 'F0002', 'S0001', 30.00, 'Pending', '2026-06-25 22:26:46');

-- --------------------------------------------------------

--
-- Table structure for table `report`
--

CREATE TABLE `report` (
  `report_id` char(5) NOT NULL,
  `report_reason` varchar(500) NOT NULL,
  `report_status` enum('Pending','Resolved') NOT NULL DEFAULT 'Pending',
  `date_report` date NOT NULL,
  `evidence_url` varchar(255) DEFAULT NULL,
  `admin_id` char(5) DEFAULT NULL,
  `client_id` char(5) DEFAULT NULL,
  `freelancer_id` char(5) DEFAULT NULL,
  `service_id` char(5) DEFAULT NULL,
  `freelancer_response` text DEFAULT NULL,
  `response_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `report`
--

INSERT INTO `report` (`report_id`, `report_reason`, `report_status`, `date_report`, `evidence_url`, `admin_id`, `client_id`, `freelancer_id`, `service_id`, `freelancer_response`, `response_date`) VALUES
('P0001', '[Late Delivery] Late Delivery', 'Resolved', '2026-06-09', NULL, NULL, 'C0002', NULL, NULL, NULL, NULL),
('P0002', '[Late Delivery] Late', 'Resolved', '2026-06-10', NULL, NULL, 'C0002', 'F0002', 'S0002', NULL, NULL),
('P0003', '[Poor Communication] Seller not responsive', 'Resolved', '2026-06-10', NULL, NULL, 'C0002', 'F0003', 'S0003', NULL, NULL),
('P0004', '[Other] work not satisfied', 'Pending', '2026-06-10', NULL, NULL, 'C0002', 'F0003', 'S0003', NULL, NULL),
('P0005', '[Poor Communication] Not respond', 'Resolved', '2026-06-11', NULL, NULL, 'C0006', 'F0004', 'S0006', NULL, NULL),
('P0006', '[Late Delivery] Late deliivery.', 'Pending', '2026-06-11', NULL, NULL, 'C0007', 'F0002', 'S0002', NULL, NULL),
('P0007', '[Poor Communication] ll', 'Pending', '2026-06-12', NULL, NULL, 'C0007', 'F0004', 'S0005', NULL, NULL);


-- --------------------------------------------------------

--
-- Table structure for table `review`
--

CREATE TABLE `review` (
  `review_id` char(5) NOT NULL,
  `review_rating` decimal(2,1) NOT NULL,
  `review_comment` varchar(1000) DEFAULT NULL,
  `review_created` date NOT NULL,
  `order_id` char(5) NOT NULL,
  `freelancer_id` char(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `review`
--

INSERT INTO `review` (`review_id`, `review_rating`, `review_comment`, `review_created`, `order_id`, `freelancer_id`) VALUES
('R0002', 2.0, 'bad service', '2026-04-09', 'O0022', 'F0005'),
('R0003', 5.0, 'good service', '2026-04-22', 'O0024', 'F0003'),
('R0005', 5.0, 'Love the drawing very cute ,I love it <3', '2026-05-06', 'O0028', 'F0002'),
('R0006', 3.0, 'not bad', '2026-05-13', 'O0032', 'F0003'),
('R0007', 1.0, 'seller rude', '2026-05-21', 'O0044', 'F0003'),
('R0008', 1.0, 'bad service', '2026-06-02', 'O0047', 'F0002'),
('R0009', 5.0, 'good service', '2026-06-11', 'O0051', 'F0002');


-- --------------------------------------------------------

--
-- Table structure for table `service`
--

CREATE TABLE `service` (
  `service_id` char(5) NOT NULL,
  `service_title` varchar(50) NOT NULL,
  `service_category` varchar(255) NOT NULL,
  `service_description` varchar(1000) NOT NULL,
  `service_price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `portfolio_url` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `freelancer_id` char(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service`
--

INSERT INTO `service` (`service_id`, `service_title`, `service_category`, `service_description`, `service_price`, `image_url`, `portfolio_url`, `is_active`, `created_at`, `freelancer_id`) VALUES
('S0001', 'I will draw a cute and funny cartoon illustration', 'Graphics Design', 'I will help you with a cartoon illustration or a character for your book, printed design, logo, t-shirt, website or advertisement. The picture will be funny and emotional. \r\n\r\n\r\n\r\nPlease, contact me before placing an order to be sure, that Im able to make the pictures. In messages, please, write me, that the pictures are for commercial use. \r\n\r\n\r\n\r\nWhen the order is placed and I have all the details, I do a quick sketch, then send it to you, after corrections I do it in color. After coloring I can change only details refered to colors (or other small things, that don&#039;t make me to change the pose or other significant details of the picture). So please be attentive to the drafts. Usually I give 3 revisions, included into packages with commercial use.', 30.00, 'img_6a282d505a054.png', '', 1, '2026-06-09 23:12:16', 'F0002'),
('S0002', 'I will draw a fashion illustration or comics', 'Graphics Design', 'I will create a fashion illustration or comics picture in my style, that you can easily use:\r\n\r\nin magazines\r\nas a print\r\nin your business\r\nin interior design', 50.00, 'img_6a282df66582a.png', '', 1, '2026-06-09 23:15:02', 'F0002'),
('S0003', 'I will be your agency facebook and instagram ads m', 'Content Creation', 'What you will get with this gig (Standard &amp; Premium):\r\n\r\nCampaign creation.\r\nAd set creation.\r\nAds graphic creation (with use of your content).\r\nCustom, interests, and lookalike audiences research and setup.\r\nDemographic audience setup\r\nFacebook Pixel installation for Wordpress, Shopify etc\r\nRetargeting ADS to maximize your ROI\r\nCampaign Optimization', 300.00, 'img_6a282fc95d3b6.png', 'port_6a282fc95d939.jpeg', 1, '2026-06-09 23:22:49', 'F0003'),
('S0004', 'I will consult on your facebook and instagram ads', 'Digital Marketing', 'This gig is for you, if you aren&#039;t ready to have someone run your ads, but need help getting your ads set up for success.\r\n\r\n\r\n\r\nIncluded in this gig (depending on package):\r\n\r\n1, 1 Hour Consultation Call (Recorded on Zoom &amp; Shared with you to Rewatch)\r\n1-2, 30 Minute Follow Up Calls (Within 30 Days of Booking Gig, Recorded on Zoom &amp; Shared with you to Rewatch)', 150.00, 'img_6a28306ede048.png', '', 1, '2026-06-09 23:25:34', 'F0003'),
('S0005', 'I will do bug fixes and app maintenance', 'Technology &amp; Coding', 'My team of developers will resolve any bugs and issues from your existing mobile application. We can also help enhance or improve any parts of your code. You will need to share your code either through a repository like GitHub. Please also document the exact bugs with specific steps to reproduce the issues. If resolving any bug takes more time than the booked hours, we will contact you to let you know', 450.00, 'img_6a2831f019f94.png', 'port_6a2831f01a59f.jpeg', 1, '2026-06-09 23:32:00', 'F0004'),
('S0006', 'Our agency will develop custom saas, custom web ap', 'Technology &amp; Coding', 'Our Services Include:\r\n\r\nCustom HTML Website Design\r\nBusiness Website Development\r\nOne-Page Websites\r\nInformative Websites\r\nAdmin Panels\r\nPayment Gateway Integration\r\n\r\n\r\nWhat We Build:\r\n\r\nIn-house business management systems\r\nProgressive Web Apps (PWA)\r\nE-commerce storefronts\r\nBooking and scheduling platforms\r\nClient dashboards and portals\r\nResponsive marketing websites\r\nHealth care applications\r\nPayment Terminal Application\r\nB2B and B2C Apps', 350.00, 'img_6a2832c32ab7f.jpg', '', 1, '2026-06-09 23:35:31', 'F0004'),
('S0007', 'I will edit cinematic youtube videos for founders ', 'Video &amp; Animation', 'Every video includes:\r\n\r\nCinematic color grading\r\nCustom motion graphics\r\nSound design\r\nLicensed high quality music\r\nDynamic text animation\r\nB-roll integration &amp; pacing optimized for retention\r\nPattern interrupts that increase watch-time.\r\n\r\n\r\nBest for:\r\n\r\nBusiness owners serious about growing their Channel\r\nFounders wanting to build authority and generate qualified leads\r\nBrands wanting movie-quality production\r\nLong-form businesses, creators, and educational content', 315.00, 'img_6a2833e16dd4a.png', '', 1, '2026-06-09 23:40:17', 'F0005'),
('S0008', 'I will build your social media strategy and 90 day', 'Video &amp; Animation', '60-minute strategy call covers:\r\n\r\nSocial media audit and competitor analysis\r\nCustom content strategy and content pillars\r\nHook frameworks and viral video formulas\r\nInstagram Reels, TikTok, and short-form video tactics\r\n90-day execution plan\r\nThe Founder&#039;s Guide playbook (frameworks, audits, tactics)\r\n\r\n\r\nBest for:\r\n\r\nFounders and CEOs past $1M in revenue\r\nCoaches, consultants, agency owners, e-commerce brands\r\nService businesses building a personal brand\r\nBusiness owners willing to be on camera\r\n\r\n\r\nNot for:\r\n\r\nFaceless brands\r\nGet-rich-quick viral schemes\r\nAnyone unwilling to commit to consistent posting', 250.00, 'img_6a2834a1639c7.png', 'port_6a2834a164148.png', 1, '2026-06-09 23:43:29', 'F0005'),
('S0009', 'I will arabic translation, english to arabic trans', 'Writing &amp; Translation', '&lt; IN MY SERVICE, I GUARANTEE THE FOLLOWING &gt;\r\n\r\nExcellent and error-free human/manual Arabic translation or subtitles;\r\nWhich is handled creatively instead of literally;\r\nFor competitive prices;\r\nWithin the time frame that best fits you;\r\nAnd with unlimited revisions.\r\n\r\n\r\nIn nearly all fields, I can translate:\r\n\r\n·        Word, PDF, or PowerPoint documents\r\n\r\n·        Websites\r\n\r\n·        Video &amp; audio\r\n\r\n·        Photos', 20.00, 'img_6a2835aee109e.png', 'port_6a2835aee1717.jpg', 1, '2026-06-09 23:47:58', 'F0006'),
('S0010', 'I will do female arabic voice over', 'Writing &amp; Translation', 'Script Translation | From English to Arabic (or vice versa)\r\nScript Proofreading | For grammar and spelling mistakes\r\nSound Editing | Remove background noise and voice normalization\r\nSynchronization | Of my voice to your video (replacing original voice)\r\nSubtitles &amp; Captions | Overlay subtitles/captions to your video, along with my VO', 25.00, 'img_6a28365b8e6ef.jpeg', '', 1, '2026-06-09 23:50:51', 'F0006'),
('S0011', 'I will record and produce a pro podcast intro', 'Music &amp; Audio', 'Tired of editing? I&#039;ll create your custom podcast intro voiceover, music, and sound design included.\r\n\r\n\r\n\r\nYouve got the show. I&#039;ll make it sound like a show.\r\n\r\n\r\n\r\nI specialize in custom intros that set the tone, tell your audience they&#039;re in good hands, and keep them listening.\r\n\r\n\r\n\r\nWhat&#039;s Included:\r\n\r\nEnglish or Spanish voiceover\r\nLicensed music (or your own track)\r\nSound design, pacing, mixing &amp; mastering\r\nDelivered in WAV and MP3 formats\r\n\r\n\r\nDon&#039;t have a script?\r\n\r\nNo problem Ill help tighten yours or write one from scratch.\r\n\r\nWith 20+ years in radio and podcasting, I&#039;ve worked with shows in every genre from indie creators to branded content.', 160.00, 'img_6a28b054e2a20.png', '', 1, '2026-06-10 08:31:16', 'F0007'),
('S0012', 'I will do statistical and medical research analysi', 'Data &amp; Analytics', 'Expertise:\r\n\r\n- Data Cleaning and Preparation\r\n\r\n- Descriptive and Inferential Statistics\r\n\r\n- Regression Analysis (Simple, Multiple, GLM)\r\n\r\n- Hypothesis Testing (t-Tests, ANOVA, ANCOVA/MANCOVA)\r\n\r\n- Chi-Square, Crosstabs, and Non-Parametric Tests\r\n\r\n- Factor Analysis (CFA/EFA) and Cluster Analysis\r\n\r\n- Data Visualization (Excel, SPSS, Eviews)\r\n\r\n- APA-style Reports and SPSS Analysis Report Writing\r\n\r\n\r\n\r\nWhy Choose Me?\r\n\r\n- Years of expertise in statistical data analysis and report writing\r\n\r\n- High-quality deliverables and accurate results\r\n\r\n- Fast turnaround times without compromising quality\r\n\r\n- Personalized support and SPSS tutoring with video tutorials\r\n\r\n\r\n\r\nWhat You&#039;ll Get:\r\n\r\n- Actionable insights from your data\r\n\r\n- Well-structured and formatted reports (APA-style)\r\n\r\n- Clear and concise data visualizations\r\n\r\n- Fast and reliable delivery', 50.00, 'img_6a2962ef9542f.jpg', '', 1, '2026-06-10 21:13:19', 'F0008'),
('S0013', 'Wedding Photographer', 'Photography', 'What You Can Expect\r\n\r\n\r\n\r\nEditing style matched to your preferences\r\nNatural, clean &amp; consistent editing\r\nFast turnaround &amp; reliable communication\r\nLong-term collaboration and dependable service\r\n\r\n\r\nEditing Services\r\n\r\n\r\n\r\nColor correction &amp; Color grading\r\nCustom style matching\r\nUse of presets or profiles\r\nCropping &amp; Straightening\r\n\r\n\r\nAdditional Services\r\n\r\n\r\n\r\nSkin retouching &amp; smoothing\r\nObject or person removal\r\nBackground cleanup &amp; Distraction removal', 150.00, 'img_6a29654a50013.jpeg', 'port_6a29654a509c0.png', 1, '2026-06-10 21:23:22', 'F0009'),
('S0014', 'Mathematics Online Tuition', 'Education &amp; Tutoring', 'Price by hour\r\nRM20/Hour', 20.00, 'img_6a296778021f1.png', 'port_6a29677802868.jpeg', 1, '2026-06-10 21:32:40', 'F0010'),
('S0016', 'Virtual Assistant Support', 'Admin &amp; Virtual Assistant', 'My goal is to deliver prompt, effective assistance to keep customers happy &amp; also drive sales and growth.\r\n\r\nServices I Offer:\r\nCustomer Support: Email, chat &amp; phone\r\nShopify VA: Store management, product uploads, customer support\r\nSocial Media VA: Messages, engagement, scheduling, reports\r\neCommerce VA: Shopify &amp; marketplace support\r\nReal Estate VA: Listings, scheduling, client follow-ups\r\nTechnical Support: Troubleshooting via chat, email, phone\r\nDaily Reporting: End-of-day summaries\r\n️\r\n\r\nTools &amp; Platforms I Work With:\r\nShopify / Shopify Inbox\r\nSocial Media Platforms (Facebook, Instagram, etc)\r\nFront App, Intercom, FreshDesk\r\nZOHO / ZOHO Mail, Google Mail\r\nClose.io..', 20.00, 'img_6a2975c5981b1.jpg', '', 1, '2026-06-10 22:33:41', 'F0012'),
('S0019', 'AutoCAD House Plan Design', 'Engineering &amp; Architecture', 'I will create professional AutoCAD drawings and house plans based on your requirements. Services include floor plans, elevations, layout modifications, technical drawings, and construction-ready documentation. Designs will be accurate, organized, and compliant with standard drafting practices. Revisions can be provided to ensure the final plan meets your expectations.', 650.00, 'img_6a297f86a8da6.png', '', 1, '2026-06-10 23:15:18', 'F0013');


-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` char(5) NOT NULL,
  `user_firstName` varchar(50) NOT NULL,
  `user_lastName` varchar(50) NOT NULL,
  `user_email` varchar(50) NOT NULL,
  `user_password` varchar(255) NOT NULL,
  `registration_type` enum('Freelancer','Client') NOT NULL,
  `admin_id` char(5) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `user_firstName`, `user_lastName`, `user_email`, `user_password`, `registration_type`, `admin_id`, `created_at`) VALUES
('U0003', 'Aina', 'Alya', 'ainaalya@gmail.com', '$2y$10$cc9.OAdDcic5Y1bkjZTYX.UjK58wy1gAoJVlq920wEuCKl9wwx17u', 'Client', NULL, '2026-06-08 14:08:46'),
('U0008', 'Admin', 'Do4Me', 'admin@do4me.com', 'Admin123', '', NULL, '2026-06-09 18:32:23'),
('U0009', 'Arjun', 'Patel', 'arjun.patel@gmail.com', '$2y$10$Vfgu2e99PGhAJIgwWBUZGOATj0Ki8g/lSEDwWqeXdm0X1y7wJt6GC', 'Freelancer', NULL, '2026-06-09 22:48:09'),
('U0010', 'Emma', 'Rara', 'emma@gmail.com', '$2y$10$xvgLlOry628GG9W1mgcDjOim/2pRObq/JhjIoQTQra2KSDvCQ13q.', 'Freelancer', NULL, '2026-06-09 23:16:12'),
('U0011', 'Amir', 'Hakim', 'amirhakim@gmail.com', '$2y$10$0cb6mNfvw7r8vYEeCEnDkulga52UuA.esY0WLukQleP34ZFibbT7e', 'Freelancer', NULL, '2026-06-09 23:28:08'),
('U0012', 'Raj', 'Kumar', 'raj.kumar@gmail.com', '$2y$10$q2riOB8pCAHXpC/YhPHbk.CAAsP7wvfuVXNe0jjsFcfoTXEqO5cyq', 'Freelancer', NULL, '2026-06-09 23:38:50'),
('U0013', 'Nurul', 'Huda', 'Huda@gmail.com', '$2y$10$9LEWBjDzey6Mi9sVNFtxfO.mwrb7Thle2knF7gmzDXX8/EFNSNpma', 'Freelancer', NULL, '2026-06-09 23:44:37'),
('U0014', 'Wong', 'Kai Xin', 'wongkaixin@gmail.com', '$2y$10$SpukG.u0Wm0CZEmYkYrPoufcCJdaW3jYyfVObFkLVJft0puYjCtNu', 'Freelancer', NULL, '2026-06-10 08:28:40'),
('U0015', 'Lee', 'Chun', 'lee.chunkit@gmail.com', '$2y$10$fLBLJRHnveMS.hYf1K6t8ehSA0hgZdwthY5ul5bUvGMe9vjnJkl6q', 'Freelancer', NULL, '2026-06-10 21:09:13'),
('U0016', 'Michelle', 'Tan', 'michelle.tan@gmail.com', '$2y$10$c/7XyRL4.HYF.8D0zpt34uupeLfY0Y53yMzH7pjZrZxCtBjF7VHFG', 'Freelancer', NULL, '2026-06-10 21:16:40'),
('U0017', 'Syafiqah', 'Suhaimi', 'syafiqah@gmail.com', '$2y$10$T27eD.v4Vj/1zt321DYnGeTUm1YGSrBT1pomcbI5dQfiJ/oPdo1Kq', 'Freelancer', NULL, '2026-06-10 21:30:19'),
('U0018', 'Putri', 'Amanda', 'putri@gmail.com', '$2y$10$MgxRevITgoijRu7S9K/LWOcWuYqyBR4fpfpPP4THGqUvzoCyLdUTW', 'Freelancer', NULL, '2026-06-10 21:59:32'),
('U0019', 'Farah', 'Nabila', 'farahnabila@gmail.com', '$2y$10$29QyXGXFfvcY6F/8MkyLY.9xmmDM5f0JqZWDECZHIyHsV6dPAJGwS', 'Freelancer', NULL, '2026-06-10 22:09:06'),
('U0020', 'Ng', 'Wei Ming', 'weiming@gmail.com', '$2y$10$hnuobHdak5fichUhsGYtA.J9ZHl1yLh2NMfUZn/i8He6znK884dZK', 'Freelancer', NULL, '2026-06-10 22:49:36'),
('U0022', 'Syarfa', 'Atiah', 'syarfaatiah@gmail.com', '$2y$10$C.jAe39G82Y9z1KwYr275.LK.LxrDe/EcYLL.EvVcM30fYPnxXpwy', 'Client', NULL, '2026-06-10 23:35:52'),
('U0025', 'Zakiah', 'Shafie', 'zakiah@gmail.com', '$2y$10$DZbVpqYkA405JGV63FD84u12UBhfSIqTJ/0zFYUoIUBWll8Q2LDie', 'Client', NULL, '2026-06-11 11:13:13'),
('U0026', 'aidil', 'ahmad', 'aidil@gmail.com', '$2y$10$7Cc7dPApGZmWk9RiSXwyIeAhVkvlJtWj8.oNLZRtzusMkePd13m9K', 'Client', NULL, '2026-06-11 14:26:12');


--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `admin_email` (`admin_email`);

--
-- Indexes for table `client`
--
ALTER TABLE `client`
  ADD PRIMARY KEY (`client_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `freelancer`
--
ALTER TABLE `freelancer`
  ADD PRIMARY KEY (`freelancer_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `message`
--
ALTER TABLE `message`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `freelancer_id` (`freelancer_id`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `freelancer_id` (`freelancer_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_token` (`token`),
  ADD UNIQUE KEY `uq_user_id` (`user_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `freelancer_id` (`freelancer_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `report`
--
ALTER TABLE `report`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `freelancer_id` (`freelancer_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `freelancer_id` (`freelancer_id`);

--
-- Indexes for table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`service_id`),
  ADD KEY `freelancer_id` (`freelancer_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `user_email` (`user_email`),
  ADD KEY `admin_id` (`admin_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `client`
--
ALTER TABLE `client`
  ADD CONSTRAINT `client_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `freelancer`
--
ALTER TABLE `freelancer`
  ADD CONSTRAINT `freelancer_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `message`
--
ALTER TABLE `message`
  ADD CONSTRAINT `message_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `client` (`client_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `message_ibfk_2` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`) ON DELETE CASCADE;

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `order_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `client` (`client_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_ibfk_2` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`),
  ADD CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `client` (`client_id`),
  ADD CONSTRAINT `payment_ibfk_3` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`),
  ADD CONSTRAINT `payment_ibfk_4` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`);

--
-- Constraints for table `report`
--
ALTER TABLE `report`
  ADD CONSTRAINT `report_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `client` (`client_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_ibfk_3` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_ibfk_4` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE SET NULL;

--
-- Constraints for table `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `review_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `review_ibfk_2` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`) ON DELETE CASCADE;

--
-- Constraints for table `service`
--
ALTER TABLE `service`
  ADD CONSTRAINT `service_ibfk_1` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`) ON DELETE CASCADE;

--
-- Constraints for table `user`
--
ALTER TABLE `user`
  ADD CONSTRAINT `user_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`) ON DELETE SET NULL;

-- Data fixes and withdrawal table (same as fix_database.sql)
-- 2. Old orders were saved with an empty payment_method (not a valid ENUM value).
UPDATE `order` SET payment_method = 'Online Banking (FPX)'
 WHERE payment_method = '' AND bank_name IS NOT NULL AND bank_name <> '';
UPDATE `order` SET payment_method = 'Credit/Debit Card'
 WHERE payment_method = '';

-- 3. Mark orders that already have a review, so the RATING button turns into RATED.
UPDATE `order` SET review_submitted = 1
 WHERE order_id IN (SELECT order_id FROM review);

-- 4. Undo text that was HTML-escaped more than once (e.g. "&amp;amp;" in bios).
UPDATE freelancer SET freelancer_bio = REPLACE(freelancer_bio, '&amp;amp;', '&amp;');
UPDATE freelancer SET freelancer_bio = REPLACE(freelancer_bio, '&amp;amp;', '&amp;');
UPDATE freelancer SET freelancer_bio = REPLACE(freelancer_bio, '&amp;#039;', '&#039;');
UPDATE service SET service_description = REPLACE(service_description, '&amp;amp;', '&amp;');
UPDATE service SET service_title = REPLACE(service_title, '&amp;amp;', '&amp;');

-- 5. Table used by admin/admin_withdrawal_management.php (it did not exist).
CREATE TABLE IF NOT EXISTS `withdrawal` (
  `withdrawal_id` char(5) NOT NULL,
  `freelancer_id` char(5) NOT NULL,
  `withdrawal_amount` decimal(10,2) NOT NULL,
  `bank_name` varchar(50) DEFAULT NULL,
  `account_number` varchar(20) DEFAULT NULL,
  `withdrawal_status` enum('Pending','Paid','Rejected') NOT NULL DEFAULT 'Pending',
  `withdrawal_date` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`withdrawal_id`),
  KEY `freelancer_id` (`freelancer_id`),
  CONSTRAINT `withdrawal_ibfk_1` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
