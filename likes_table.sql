-- ============================================================
-- likes table for the "Histori Like" feature on Profile.php
-- Import this in phpMyAdmin (database: pjbl_db) once.
-- ============================================================

CREATE TABLE IF NOT EXISTS `likes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `species_slug` varchar(255) NOT NULL,
  `species_name` varchar(255) NOT NULL,
  `species_type` varchar(50) DEFAULT NULL,
  `species_img` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_species` (`user_id`, `species_slug`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `likes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
