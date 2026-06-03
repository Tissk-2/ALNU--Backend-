<?php
/**
 * species_loader.php
 *
 * Shared species data loader for the detail pages (komodo2.php, Bekantan.php,
 * etc). Each detail page sets these BEFORE include:
 *
 *   $species_table         'fauna' | 'flora'
 *   $species_link          e.g. 'komodo2.php' — value to match against detail_link
 *   $species_fallback_name e.g. 'Komodo' — fallback name lookup
 *   $species_defaults      assoc array with fallback values used when the DB
 *                          has no matching row (or the additional_columns.sql
 *                          migration hasn't been imported yet). Recognized keys:
 *                            name, latin, status, habitat, desc_short, image,
 *                            taxonomy (assoc Kingdom=>... Filum=>... etc),
 *                            sound (fauna only).
 *
 * After include, these are available to the page:
 *
 *   $sp_name, $sp_latin, $sp_status, $sp_habitat   (htmlspecialchars'd)
 *   $sp_desc_short                                  (raw — page decides escaping)
 *   $sp_image                                       (htmlspecialchars'd)
 *   $sp_taxonomy                                    (assoc, all htmlspecialchars'd)
 *   $sp_sound                                       (raw path; fauna only)
 *   $species                                        (raw DB row, or null)
 */

if (!isset($conn) || !$conn) {
    $species = null;
} else {
    $species = null;
    // Try full column list first (post-migration), fall back to the basic
    // pre-migration columns so the page still renders on an old schema.
    $cols_full  = "id, nama_lokal, nama_latin, status_konservasi, habitat, deskripsi_singkat, deskripsi_fisik, peran_ekologis, gambar_utama, kingdom, filum, kelas, ordo, famili, genus, spesies"
                . ($species_table === 'fauna' ? ', file_suara' : '');
    $cols_basic = "id, nama_lokal, nama_latin, status_konservasi, habitat, deskripsi_singkat, deskripsi_fisik, peran_ekologis, gambar_utama";
    foreach ([$cols_full, $cols_basic] as $cols) {
        try {
            $stmt = $conn->prepare("SELECT $cols FROM `$species_table` WHERE detail_link = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('s', $species_link);
                $stmt->execute();
                $species = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            }
            if (!$species) {
                $stmt = $conn->prepare("SELECT $cols FROM `$species_table` WHERE nama_lokal = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('s', $species_fallback_name);
                    $stmt->execute();
                    $species = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                }
            }
            break; // succeeded — stop trying alternate column lists
        } catch (Throwable $e) {
            $species = null; // try the basic column list next iteration
        }
    }
}

$_d = $species_defaults ?? [];
$_def_tax = $_d['taxonomy'] ?? [];

$sp_name       = htmlspecialchars($species['nama_lokal']        ?? ($_d['name']       ?? ''), ENT_QUOTES);
$sp_latin      = htmlspecialchars($species['nama_latin']        ?? ($_d['latin']      ?? ''), ENT_QUOTES);
$sp_status     = htmlspecialchars($species['status_konservasi'] ?? ($_d['status']     ?? ''), ENT_QUOTES);
$sp_habitat   = htmlspecialchars($species['habitat']            ?? ($_d['habitat']    ?? ''), ENT_QUOTES);
$sp_desc_short = $species['deskripsi_singkat'] ?? ($_d['desc_short'] ?? '');
$sp_image      = htmlspecialchars(
    !empty($species['gambar_utama'])
        ? $species['gambar_utama']
        : ($_d['image'] ?? 'images/placeholder.png'),
    ENT_QUOTES
);

// Flora taxonomy uses "Divisi" instead of "Filum" by convention.
$_filum_label = (($species_table ?? '') === 'flora') ? 'Divisi' : 'Filum';
$_taxonomy_map = [
    'Kingdom'      => 'kingdom',
    $_filum_label  => 'filum',
    'Kelas'        => 'kelas',
    'Ordo'         => 'ordo',
    'Famili'       => 'famili',
    'Genus'        => 'genus',
    'Spesies'      => 'spesies',
];
$sp_taxonomy = [];
foreach ($_taxonomy_map as $label => $col) {
    $val = $species[$col] ?? null;
    if (!$val) {
        // Default may be keyed by the label, OR by the alternate label
        // (Filum/Divisi). Try the exact label first, then the alternate.
        $val = $_def_tax[$label] ?? null;
        if (!$val && $label === 'Filum')  $val = $_def_tax['Divisi'] ?? '';
        if (!$val && $label === 'Divisi') $val = $_def_tax['Filum']  ?? '';
        if (!$val) $val = '';
    }
    if ($val !== '') {
        $sp_taxonomy[$label] = htmlspecialchars($val, ENT_QUOTES);
    }
}

$sp_sound = '';
if (($species_table ?? '') === 'fauna') {
    $sp_sound = $species['file_suara'] ?? '';
    if (!$sp_sound) $sp_sound = $_d['sound'] ?? '';
}
