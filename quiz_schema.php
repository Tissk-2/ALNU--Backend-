<?php
/**
 * quiz_schema.php — ensures the `quiz_scores` table exists (self-healing,
 * mirrors species_schema.php). Included by quiz_api.php, so the quiz works
 * out of the box without a manual SQL import.
 */
if (!function_exists('alnu_ensure_quiz_table')) {
    function alnu_ensure_quiz_table($conn) {
        static $done = false;
        if ($done || !$conn) return;
        $done = true;
        try {
            $conn->query(
                "CREATE TABLE IF NOT EXISTS `quiz_scores` (
                    `id`         INT AUTO_INCREMENT PRIMARY KEY,
                    `user_id`    INT NOT NULL,
                    `username`   VARCHAR(150) NOT NULL,
                    `kategori`   VARCHAR(20)  NOT NULL,
                    `skor`       INT NOT NULL,
                    `total`      INT NOT NULL,
                    `persen`     INT NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX (`persen`),
                    INDEX (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
        } catch (Throwable $e) {
            // No CREATE privilege or other issue — quiz still runs, scores
            // just won't persist. Degrades gracefully.
        }
    }
}
