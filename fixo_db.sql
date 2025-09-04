-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 31, 2025 at 06:40 AM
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
-- Database: `fixo_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `service_ids` text DEFAULT NULL,
  `product_ids` text DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `time_slot` varchar(20) DEFAULT NULL,
  `status` enum('pending','accepted','rejected','completed') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `day` varchar(20) NOT NULL,
  `provider_id` int(11) DEFAULT NULL,
  `provider_assignments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`provider_assignments`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_id`, `service_id`, `service_ids`, `product_ids`, `total_price`, `address`, `phone`, `profile_pic`, `time_slot`, `status`, `created_at`, `day`, `provider_id`, `provider_assignments`) VALUES
(168, 16, 1, '[1]', '[5]', 69.00, 'dcdfcdcdfvbvf', '5631234567', '', '09:00 - 12:00', 'completed', '2025-03-25 14:51:08', 'Tuesday', NULL, NULL),
(170, 16, 1, '[1]', '[5]', 69.00, 'dcdfcdcdfvbvf', '5631234567', '', '09:00 - 12:00', 'pending', '2025-03-27 22:52:18', 'Monday', NULL, NULL),
(171, 16, 1, '[1,5]', '[6,7]', 487.99, 'dcdfcdcdfvbvf', '5631234567', '', '12:00 - 15:00', 'completed', '2025-03-27 22:53:16', 'Monday', NULL, NULL),
(172, 16, 2, '[2]', '[40]', 69.50, '56, Silver Heights, Vesu, Surat, Gujarat', '9012345678', 'https://i.ibb.co/8vbWrFK/Z-2.jpg', '09:00 - 12:00', 'completed', '2025-03-28 12:48:57', 'Monday', NULL, NULL),
(173, 16, 2, '[2]', '[18,19]', 178.00, '56, Silver Heights, Vesu, Surat, Gujarat', '9012345678', 'https://i.ibb.co/8vbWrFK/Z-2.jpg', '09:00 - 12:00', 'completed', '2025-03-28 23:39:59', 'Monday', NULL, NULL),
(174, 16, 1, '[1]', '[13,12]', 958.40, '56, Silver Heights, Vesu, Surat, Gujarat', '9012345678', 'https://i.ibb.co/8vbWrFK/Z-2.jpg', '09:00 - 12:00', 'pending', '2025-03-30 02:48:08', 'Monday', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `booking_service_assignments`
--

CREATE TABLE `booking_service_assignments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_service_assignments`
--

INSERT INTO `booking_service_assignments` (`id`, `booking_id`, `service_id`, `provider_id`) VALUES
(11, 172, 2, 22),
(12, 173, 2, 22);

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `expiry_date` date NOT NULL,
  `max_uses` int(11) NOT NULL DEFAULT 0,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `customer_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `discount_type`, `discount_value`, `expiry_date`, `max_uses`, `used_count`, `is_active`, `created_at`, `customer_id`) VALUES
(3, 'new20', 'percentage', 20.00, '2025-04-15', 200, 18, 1, '2025-03-16 23:34:35', NULL),
(4, 'new50', 'percentage', 50.00, '2025-04-27', 5, 1, 1, '2025-03-28 12:47:27', 16);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `provider_id` int(11) DEFAULT NULL,
  `product_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`product_ids`)),
  `total_price` decimal(10,2) NOT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) NOT NULL,
  `time_slot` varchar(50) NOT NULL,
  `day` varchar(50) NOT NULL,
  `status` enum('pending','assigned','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `payment_id` varchar(100) NOT NULL,
  `status` enum('pending','success','failed') NOT NULL DEFAULT 'pending',
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `user_id`, `booking_id`, `payment_id`, `status`, `amount`, `created_at`) VALUES
(26, 16, 1742894417, 'pay_QAyJQI99tZGKHd', 'success', 69.00, '2025-03-25 09:21:08'),
(28, 16, 1743096105, 'pay_QBtb3hBBdOsJ4I', 'success', 69.00, '2025-03-27 17:22:18'),
(29, 16, 1743096158, 'pay_QBtbzVkc1jS4El', 'success', 487.99, '2025-03-27 17:23:16'),
(30, 16, 1743146305, 'pay_QC7r2NSVIUNpS2', 'success', 69.50, '2025-03-28 07:18:57'),
(31, 16, 1743185345, 'pay_QCIwJgwufQS2Yh', 'success', 178.00, '2025-03-28 18:09:59'),
(32, 16, 1743283051, 'pay_QCkgcZNhiXeJtj', 'success', 958.40, '2025-03-29 21:18:08');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subservice_id` int(11) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `image`, `created_at`, `price`, `subservice_id`, `description`) VALUES
(9, 'Tap Repair', 'uploads/products/1743107802_Tap Repair.webp', '2025-03-27 20:36:42', 179.00, 8, 'Fixing leaking or malfunctioning taps.​'),
(10, 'Water Mixer Tap Repair', 'uploads/products/1743107832_Tap Installation.webp', '2025-03-27 20:37:12', 49.00, 8, 'Repairing issues with water mixer taps'),
(11, 'Water Tank Repair', 'uploads/products/1743107880_Water Tank Repair.webp', '2025-03-27 20:38:00', 169.00, 9, 'Repairing leaks or damages in water tanks'),
(12, 'Water Tank Cleaning', 'uploads/products/1743107930_Water Tank Cleaning.webp', '2025-03-27 20:38:50', 1099.00, 9, 'Cleaning loft-placed water tanks'),
(13, 'Motor Air Cavity Removal', 'uploads/products/1743108050_Motor Air Cavity Removal.webp', '2025-03-27 20:40:50', 99.00, 10, 'Removing air cavities from motors to ensure proper functioning'),
(14, 'New External Wiring', 'uploads/products/1743108127_New External Wiring.webp', '2025-03-27 20:42:07', 89.00, 12, 'Installation of new external wiring up to 5 meters'),
(15, 'New Internal Wiring', 'uploads/products/1743108168_New Internal Wiring.webp', '2025-03-27 20:42:48', 159.00, 12, 'Installation of new internal wiring up to 5 meters'),
(16, 'Doorbell Installation', 'uploads/products/1743108258_Doorbell Installation.webp', '2025-03-27 20:44:18', 59.00, 13, 'Installing a new doorbell system'),
(17, 'Doorbell Replacement', 'uploads/products/1743108290_Doorbell Replacement.webp', '2025-03-27 20:44:50', 79.00, 13, 'Replacing an existing doorbell with a new one'),
(18, 'Single-Pole MCB Installation', 'uploads/products/1743108530_Single-Pole MCB Installation.webp', '2025-03-27 20:48:50', 99.00, 14, 'Installing a single-pole Miniature Circuit Breaker to prevent short circuits'),
(19, 'MCB Replacement', 'uploads/products/1743108580_MCB Replacement.webp', '2025-03-27 20:49:40', 79.00, 14, 'Replacing a faulty MCB or fuse'),
(20, 'Laptop Screen Replacement', 'uploads/products/1743108843_Laptop Repair.jpg', '2025-03-27 20:54:03', 7500.00, 15, 'Cracked or non-functional laptop screen? Get a high-quality replacement screen installed by experts'),
(21, 'Laptop Battery & Charging Issue Fix', 'uploads/products/1743108891_Laptop Battery Replacement.jpg', '2025-03-27 20:54:51', 2500.00, 15, 'Get a new battery for your laptop to fix charging issues and improve battery backup'),
(22, 'Hardware Upgrades', 'uploads/products/1743108931_A technician installing RAM and SSD in a laptop.jpg', '2025-03-27 20:55:31', 5000.00, 15, 'Boost your PC/laptop speed by upgrading to a high-performance SSD and adding extra RAM'),
(23, 'Virus & Malware Removal', 'uploads/products/1743108968_Virus.jpg', '2025-03-27 20:56:08', 2500.00, 15, 'emove all types of viruses, malware, and spyware, and install an advanced security solution for protection'),
(25, 'Intense Bathroom Cleaning', 'uploads/products/1743136632_Complete Kitchen Cleaning.webp', '2025-03-28 04:37:12', 499.00, 16, 'In-depth cleaning using a scrub machine for floors and tiles, ensuring removal of tough stains and grime.​'),
(26, 'Move-in Bathroom Cleaning', 'uploads/products/1743136720_Move-in Bathroom Cleaning.webp', '2025-03-28 04:38:40', 579.00, 16, 'Comprehensive cleaning ideal for new or recently vacated homes, including extra attention to floors and tiles with a scrub machine'),
(27, 'Chimney Cleaning', 'uploads/products/1743136756_Chimney Cleaning.webp', '2025-03-28 04:39:16', 599.00, 16, 'Exterior, mesh, and filter cleaning of chimneys using a steam machine; excludes motor cleaning and repair.'),
(28, 'Sofa Cleaning', 'uploads/products/1743136847_Sofa Cleaning.webp', '2025-03-28 04:40:47', 499.00, 17, 'Dry vacuuming to remove dirt particles followed by wet shampooing on fabric sofas to eliminate stains and spillages.'),
(29, 'Dining Table & Chairs Cleaning', 'uploads/products/1743136888_Dining Table & Chairs Cleaning.webp', '2025-03-28 04:41:28', 299.00, 17, 'Dusting and wet wiping of furniture surfaces; includes wet shampooing of cushioned fabric chairs to remove tough stains.'),
(30, 'Bathroom Holder & Hanger Installation', 'uploads/products/1743136994_Bathroom Holder & Hanger Installation.webp', '2025-03-28 04:43:14', 69.00, 18, 'Installation of bathroom accessories such as holders and hangers'),
(31, 'Drill & Hang (Wall Decor)', 'uploads/products/1743137060_Drill & Hang.webp', '2025-03-28 04:44:20', 49.00, 18, 'Assistance with drilling and hanging various wall décor items.​'),
(32, 'Bathroom Mirror Installation', 'uploads/products/1743137101_Bathroom Mirror Installation.webp', '2025-03-28 04:45:01', 79.00, 18, 'Mounting and securing bathroom mirrors.'),
(33, 'Plastic Buffer Installation', 'uploads/products/1743137145_Plastic Buffer Installation.webp', '2025-03-28 04:45:45', 79.00, 19, 'Replacing or installing plastic buffers on furniture legs.​'),
(34, 'Chair Wheels Fitting', 'uploads/products/1743137198_Chair Wheels Fitting.webp', '2025-03-28 04:46:38', 109.00, 19, 'Attaching or replacing wheels on chairs.'),
(35, 'Curtain Blinds Measurement', 'uploads/products/1743137242_Curtain Blinds Measurement.webp', '2025-03-28 04:47:22', 69.00, 20, 'Measuring windows for curtain blinds installation'),
(36, 'Manicure', 'uploads/products/1743139468_Manicure.webp', '2025-03-28 05:24:28', 399.00, 21, 'Professional care for hands and nails, including cleaning, shaping, and polishing'),
(37, 'Pedicure', 'uploads/products/1743139502_Pedicure.webp', '2025-03-28 05:25:02', 499.00, 21, 'Comprehensive foot care service that includes cleaning, exfoliating, and nail care'),
(38, 'Haircut for Kids', 'uploads/products/1743139551_Haircut for Kids.webp', '2025-03-28 05:25:51', 209.00, 22, 'Specialized haircut services for boys aged 2 years and above, provided by trained stylists'),
(39, 'Installation', 'uploads/products/1743139659_Geyser Installation.webp', '2025-03-28 05:27:39', 499.00, 23, 'Comprehensive repair and maintenance services for various brands and models of water purifiers'),
(40, 'Inverter Servicing', 'uploads/products/1743146213_Inverter Servicing.webp', '2025-03-28 07:16:53', 139.00, 24, 'Terminal dust removal and distilled water top-up for inverter');

-- --------------------------------------------------------

--
-- Table structure for table `providers`
--

CREATE TABLE `providers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `availability` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`availability`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `provider_availability`
--

CREATE TABLE `provider_availability` (
  `id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `day_of_week` varchar(10) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `provider_availability`
--

INSERT INTO `provider_availability` (`id`, `provider_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(47, 22, 'Monday', '09:00:00', '12:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `provider_products`
--

CREATE TABLE `provider_products` (
  `provider_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `visiting_cost` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `provider_products`
--

INSERT INTO `provider_products` (`provider_id`, `product_id`, `visiting_cost`) VALUES
(22, 40, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `provider_services`
--

CREATE TABLE `provider_services` (
  `id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `provider_services`
--

INSERT INTO `provider_services` (`id`, `provider_id`, `service_id`) VALUES
(12, 22, 2);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `icon` varchar(255) NOT NULL DEFAULT 'fas fa-tools',
  `descriptions` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `created_at`, `icon`, `descriptions`) VALUES
(1, 'Plumbing Service', '[\"Faucet installation and repair\",\"Pipe leakage fixing\",\"Drain cleaning and unclogging\",\"Water heater installation and repair\"]', '2025-03-07 15:24:36', 'fas fa-wrench', '[]'),
(2, 'Electrical Repair', '[\"Wiring and rewiring\",\"Fan and light installation\",\"Power backup and inverter installation\",\"Electrical appliance repair\"]', '2025-03-07 15:24:36', 'fas fa-bolt', '[]'),
(4, 'Home Cleaning', '[\"Deep cleaning (kitchen, bathroom, bedroom, living room)\",\"Carpet and sofa cleaning\",\"Floor and tiles cleaning\",\"Office and commercial cleaning\"]', '2025-03-07 17:13:39', 'fas fa-broom', '[]'),
(5, 'Carpentry ', '[\"Furniture repair and assembly\",\"Door and window fixing\",\"Wooden flooring and polishing\",\"Custom furniture making\"]', '2025-03-07 17:14:34', 'fas fa-hammer', '[]'),
(9, 'Beauty & Salon Services', '[\"Haircut, styling, and coloring\",\"Facial, waxing, and threading\",\"Manicure and pedicure\",\"Bridal and party makeup\"]', '2025-03-25 08:46:41', 'fas fa-cut', NULL),
(10, 'RO & Water Purifier Services', '[\"RO installation and maintenance\",\"Water filter cleaning and replacement\",\"UV and UF filter servicing\",\"Leakage and pressure adjustment\"]', '2025-03-25 08:47:31', 'fas fa-tint', NULL),
(11, 'Laundry & Dry Cleaning', '[\"Washing and ironing services\",\"Dry cleaning for delicate fabrics\",\"Carpet and curtain cleaning\",\"Shoe and bag cleaning\"]', '2025-03-25 08:48:14', 'fas fa-tshirt', NULL),
(12, 'Gardening & Landscaping', '[\"Lawn mowing and maintenance\",\"Planting and garden setup\",\"Tree trimming and removal\",\"Organic gardening solutions\"]', '2025-03-25 08:49:23', 'fas fa-seedling', NULL),
(13, 'Massage & Spa at Home', '[\"Full-body massage\",\"Aromatherapy and deep tissue massage\",\"Foot and head massageFoot and head massage\",\"Stress-relief therapy\"]', '2025-03-25 08:50:54', 'fas fa-spa', NULL),
(15, 'Pet Care & Grooming', '[\"Dog and cat grooming\",\"Pet training services\",\"Veterinary home visits\",\"Pet boarding and daycare\"]', '2025-03-25 08:52:39', 'fas fa-paw', NULL),
(16, 'Cooking & Chef Services', '[\"Home chef services\",\"Daily meal preparation\",\"Special occasion catering\",\"Custom meal planning\"]', '2025-03-25 08:54:25', 'fas fa-utensils', NULL),
(18, 'CCTV & Security System Services', '[\"CCTV camera installation\",\"Video door phone setup\",\"Burglar alarm and security system installation\",\"Remote monitoring setup\"]', '2025-03-25 09:04:20', 'fas fa-video', NULL),
(19, 'Computer Repair', '[\"Laptop and desktop repair\",\"Software installation and troubleshooting\",\"Wi-Fi and network setup\",\"Data recovery and virus removal\"]', '2025-03-26 20:44:33', 'fas fa-laptop', NULL),
(20, 'Geyser Repair & Installation', '[\"New geyser installation\",\"Leakage and heating issue repair\",\"Regular maintenance and cleaning\",\"Thermostat and element replacement\"]', '2025-03-26 20:46:29', 'fas fa-burn', NULL),
(21, 'Fitness & Yoga Trainers', '[\"Personal fitness training\",\"Yoga and meditation sessions\",\"Home workout plans\",\"Weight loss and diet consultation\"]', '2025-03-26 20:47:26', 'fas fa-dumbbell', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `subservices`
--

CREATE TABLE `subservices` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subservices`
--

INSERT INTO `subservices` (`id`, `service_id`, `name`, `created_at`) VALUES
(8, 1, 'Tap & Mixer Services', '2025-03-27 20:35:27'),
(9, 1, 'Water Tank Services', '2025-03-27 20:35:37'),
(10, 1, 'Motor Services', '2025-03-27 20:39:03'),
(12, 2, 'Wiring Services', '2025-03-27 20:41:17'),
(13, 2, 'Doorbell Services', '2025-03-27 20:43:41'),
(14, 2, 'MCB & Submeter Services', '2025-03-27 20:48:03'),
(15, 19, 'Laptop Repair', '2025-03-27 20:53:14'),
(16, 4, 'Bathroom & Kitchen Cleaning', '2025-03-28 04:32:36'),
(17, 4, 'Sofa & Carpet Cleaning', '2025-03-28 04:39:29'),
(18, 5, 'Drill & Hang Services', '2025-03-28 04:42:11'),
(19, 5, 'Furniture Repair Services', '2025-03-28 04:42:21'),
(20, 5, 'Window & Curtain Service', '2025-03-28 04:42:30'),
(21, 9, 'Manicure & Pedicure Services Manicure', '2025-03-28 05:08:26'),
(22, 9, 'Salon Services for Kids & Men', '2025-03-28 05:25:16'),
(23, 10, 'Water Purifier installation', '2025-03-28 05:26:09'),
(24, 2, 'Inverter & Stabilizer Services', '2025-03-28 07:16:11');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','provider','admin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `name` varchar(255) NOT NULL DEFAULT '',
  `phone` varchar(20) NOT NULL DEFAULT '',
  `profile_pic` varchar(255) DEFAULT NULL,
  `visiting_cost` decimal(10,2) DEFAULT 0.00,
  `bio` text DEFAULT '',
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `role`, `created_at`, `name`, `phone`, `profile_pic`, `visiting_cost`, `bio`, `address`) VALUES
(1, 'aa@g.com', '123456', 'admin', '2025-03-07 14:25:05', '', '', NULL, 0.00, '', NULL),
(10, 'admin@gmail.com', '$2y$10$5wsgNjkCJd.7Sui6CodIWOHZZlS61r4Dhssi.MfJ05bEYQrhUdUkG', 'admin', '2025-03-07 16:03:50', '', '', NULL, 0.00, '', NULL),
(16, 'n@g.com', '$2y$10$0X0lZ8GF/yqo0xEZURpuiebCPYWljH7iE216IIxosBBLnS.9VKY.K', 'customer', '2025-03-25 09:04:57', 'Naivedh Jariwala', '9012345678', 'https://i.ibb.co/8vbWrFK/Z-2.jpg', 0.00, '', '56, Silver Heights, Vesu, Surat, Gujarat'),
(22, 'p@g.com', '$2y$10$645C2nqARwf1bUVHkLB2J.s7dqdYbxa4jEzMJctBX7WcaIp9rckYC', 'provider', '2025-03-27 19:15:58', 'Amit Patel', '9876543210', 'https://i.ibb.co/3yMsqjzg/Z-1.jpg', 0.00, '', NULL),
(24, 'hh@g.com', '$2y$10$WzozJbgCaoLq8W818Pvjuu4emzSg5u1Mf49iWdKRRK9WcwaPkEHy6', 'customer', '2025-03-29 20:22:21', '', '', NULL, 0.00, '', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`customer_id`),
  ADD KEY `fk_service` (`service_id`),
  ADD KEY `fk_provider` (`provider_id`);

--
-- Indexes for table `booking_service_assignments`
--
ALTER TABLE `booking_service_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`,`service_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `fk_payments_user_id` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subservice_id` (`subservice_id`);

--
-- Indexes for table `providers`
--
ALTER TABLE `providers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `provider_availability`
--
ALTER TABLE `provider_availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `provider_products`
--
ALTER TABLE `provider_products`
  ADD PRIMARY KEY (`provider_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `provider_services`
--
ALTER TABLE `provider_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `provider_id` (`provider_id`,`service_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subservices`
--
ALTER TABLE `subservices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `booking_service_assignments`
--
ALTER TABLE `booking_service_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `providers`
--
ALTER TABLE `providers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `provider_availability`
--
ALTER TABLE `provider_availability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `provider_services`
--
ALTER TABLE `provider_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `subservices`
--
ALTER TABLE `subservices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `fk_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_provider` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_service_assignments`
--
ALTER TABLE `booking_service_assignments`
  ADD CONSTRAINT `booking_service_assignments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `booking_service_assignments_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `booking_service_assignments_ibfk_3` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `coupons`
--
ALTER TABLE `coupons`
  ADD CONSTRAINT `coupons_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`subservice_id`) REFERENCES `subservices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `providers`
--
ALTER TABLE `providers`
  ADD CONSTRAINT `providers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `provider_availability`
--
ALTER TABLE `provider_availability`
  ADD CONSTRAINT `provider_availability_ibfk_1` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `provider_products`
--
ALTER TABLE `provider_products`
  ADD CONSTRAINT `provider_products_ibfk_1` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `provider_products_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `provider_services`
--
ALTER TABLE `provider_services`
  ADD CONSTRAINT `provider_services_ibfk_1` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `provider_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subservices`
--
ALTER TABLE `subservices`
  ADD CONSTRAINT `subservices_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
