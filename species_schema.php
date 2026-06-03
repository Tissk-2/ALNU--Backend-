<?php
/**
 * species_schema.php
 *
 * Idempotent schema migration for flora/fauna columns introduced after the
 * initial schema. Include this from detail.php and any admin form that
 * reads or writes these columns. The check runs at most once per request,
 * so admin Add/Edit can never crash on a database that predates these
 * columns — they are created on demand.
 *
 * Ensures (adds if missing):
 *   - deskripsi_status TEXT                              (Status Konservasi paragraph)
 *   - sumber TEXT                                        (source / references)
 *   - kingdom, filum, kelas, ordo, famili, genus, spesies VARCHAR(100)  (taxonomy)
 *   - file_suara VARCHAR(255)                            (fauna only — sound clip path)
 */

if (!function_exists('alnu_ensure_species_columns')) {
    function alnu_ensure_species_columns($conn) {
        static $done = false;
        if ($done || !$conn) return;
        $done = true;

        // Columns shared by both tables: name => column definition.
        $shared = [
            'deskripsi_status' => 'TEXT NULL',
            'sumber'           => 'TEXT NULL',
            'kingdom'          => 'VARCHAR(100) DEFAULT NULL',
            'filum'            => 'VARCHAR(100) DEFAULT NULL',
            'kelas'            => 'VARCHAR(100) DEFAULT NULL',
            'ordo'             => 'VARCHAR(100) DEFAULT NULL',
            'famili'           => 'VARCHAR(100) DEFAULT NULL',
            'genus'            => 'VARCHAR(100) DEFAULT NULL',
            'spesies'          => 'VARCHAR(100) DEFAULT NULL',
        ];
        $perTable = [
            'flora' => $shared,
            'fauna' => $shared + ['file_suara' => 'VARCHAR(255) DEFAULT NULL'],
        ];

        foreach ($perTable as $tbl => $cols) {
            foreach ($cols as $col => $type) {
                try {
                    $res = $conn->query("SHOW COLUMNS FROM `$tbl` LIKE '$col'");
                    if ($res && $res->num_rows === 0) {
                        $conn->query("ALTER TABLE `$tbl` ADD COLUMN `$col` $type");
                    }
                } catch (Throwable $e) {
                    // Table missing or no ALTER privilege — skip silently so the
                    // page still renders; the feature degrades gracefully.
                }
            }
        }
    }
}
