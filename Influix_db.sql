-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Jan 06, 2026 at 05:01 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `Influix_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `brand_profiles`
--

CREATE TABLE `brand_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `contact_name` varchar(255) DEFAULT NULL,
  `work_email` varchar(255) DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `instagram` varchar(255) DEFAULT NULL,
  `goal` varchar(100) DEFAULT NULL,
  `onboarding_completed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brand_profiles`
--

INSERT INTO `brand_profiles` (`id`, `user_id`, `company_name`, `contact_name`, `work_email`, `industry`, `website`, `instagram`, `goal`, `onboarding_completed`) VALUES
(1, 1, 'Test Brand Company', NULL, NULL, NULL, NULL, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `campaigns`
--

CREATE TABLE `campaigns` (
  `id` int(11) NOT NULL,
  `brand_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `brand_name` varchar(255) NOT NULL,
  `objective` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `product_description` text DEFAULT NULL,
  `platform` varchar(50) NOT NULL,
  `deliverables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`deliverables`)),
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `application_close_date` date NOT NULL,
  `payout_per_creator` int(11) NOT NULL,
  `slots` int(11) NOT NULL,
  `total_budget` int(11) NOT NULL,
  `min_followers` int(11) DEFAULT 0,
  `max_followers` int(11) DEFAULT 0,
  `location_req` varchar(255) DEFAULT NULL,
  `language_req` varchar(255) DEFAULT NULL,
  `content_brief` text DEFAULT NULL,
  `talking_points` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`talking_points`)),
  `hashtags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`hashtags`)),
  `mentions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`mentions`)),
  `dos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dos`)),
  `donts` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`donts`)),
  `app_store_link` varchar(255) DEFAULT NULL,
  `play_store_link` varchar(255) DEFAULT NULL,
  `website_link` varchar(255) DEFAULT NULL,
  `visibility` enum('public','private') DEFAULT 'public',
  `status` enum('draft','active','closed','completed') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `campaigns`
--

INSERT INTO `campaigns` (`id`, `brand_id`, `name`, `brand_name`, `objective`, `description`, `product_description`, `platform`, `deliverables`, `start_date`, `end_date`, `application_close_date`, `payout_per_creator`, `slots`, `total_budget`, `min_followers`, `max_followers`, `location_req`, `language_req`, `content_brief`, `talking_points`, `hashtags`, `mentions`, `dos`, `donts`, `app_store_link`, `play_store_link`, `website_link`, `visibility`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Test Campaign', 'Test Brand Company', 'Awareness', 'Test campaign description', 'Test product description', 'instagram', '[{\"content_type\":\"post\",\"quantity\":1,\"duration\":\"\",\"is_ugc\":false},{\"content_type\":\"reel\",\"quantity\":1,\"duration\":\"30s\",\"is_ugc\":false}]', '2026-01-15', '2026-02-15', '2026-01-10', 5000, 5, 25000, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'public', 'draft', '2026-01-06 03:53:02', '2026-01-06 03:53:02');

-- --------------------------------------------------------

--
-- Table structure for table `campaign_applications`
--

CREATE TABLE `campaign_applications` (
  `id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `creator_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `campaign_applications`
--

INSERT INTO `campaign_applications` (`id`, `campaign_id`, `creator_id`, `status`, `applied_at`) VALUES
(1, 1, 2, 'pending', '2026-01-06 03:53:02');

-- --------------------------------------------------------

--
-- Table structure for table `campaign_invitations`
--

CREATE TABLE `campaign_invitations` (
  `id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `creator_id` int(11) NOT NULL,
  `invited_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `creator_profiles`
--

CREATE TABLE `creator_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `audience_type` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`audience_type`)),
  `age_ranges` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`age_ranges`)),
  `gender_split` varchar(50) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `languages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`languages`)),
  `pricing_reel` int(11) DEFAULT NULL,
  `pricing_story` int(11) DEFAULT NULL,
  `pricing_static_post` int(11) DEFAULT NULL,
  `pricing_long_form_video` int(11) DEFAULT NULL,
  `profile_completed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `creator_profiles`
--

INSERT INTO `creator_profiles` (`id`, `user_id`, `audience_type`, `age_ranges`, `gender_split`, `country`, `state`, `city`, `languages`, `pricing_reel`, `pricing_story`, `pricing_static_post`, `pricing_long_form_video`, `profile_completed`) VALUES
(1, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role` enum('brand','creator') NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `full_name`, `email`, `password`, `created_at`, `updated_at`) VALUES
(1, 'brand', 'Test Brand Company', 'test@brand.com', '$2y$10$t5T3H5DDx7oAz6/F4v1ISeLxqcoPEIyo8SsuYHAxgzJ3JK37qKhaC', '2026-01-06 03:53:02', '2026-01-06 03:53:02'),
(2, 'creator', 'Test Creator', 'test@creator.com', '$2y$10$mmQjVS2HrBoEeEY4qfbBI.D3r1mxuertYioPZtqPAPqIQY8rpbT4S', '2026-01-06 03:53:02', '2026-01-06 03:53:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `brand_profiles`
--
ALTER TABLE `brand_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `brand_id` (`brand_id`);

--
-- Indexes for table `campaign_applications`
--
ALTER TABLE `campaign_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_application` (`campaign_id`,`creator_id`),
  ADD KEY `creator_id` (`creator_id`);

--
-- Indexes for table `campaign_invitations`
--
ALTER TABLE `campaign_invitations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_invitation` (`campaign_id`,`creator_id`),
  ADD KEY `creator_id` (`creator_id`);

--
-- Indexes for table `creator_profiles`
--
ALTER TABLE `creator_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_token` (`session_token`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `brand_profiles`
--
ALTER TABLE `brand_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `campaigns`
--
ALTER TABLE `campaigns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `campaign_applications`
--
ALTER TABLE `campaign_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `campaign_invitations`
--
ALTER TABLE `campaign_invitations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `creator_profiles`
--
ALTER TABLE `creator_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `brand_profiles`
--
ALTER TABLE `brand_profiles`
  ADD CONSTRAINT `brand_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD CONSTRAINT `campaigns_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `campaign_applications`
--
ALTER TABLE `campaign_applications`
  ADD CONSTRAINT `campaign_applications_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_applications_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `campaign_invitations`
--
ALTER TABLE `campaign_invitations`
  ADD CONSTRAINT `campaign_invitations_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_invitations_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `creator_profiles`
--
ALTER TABLE `creator_profiles`
  ADD CONSTRAINT `creator_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
