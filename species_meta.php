<?php
// species_meta.php
// Shared metadata for all species, keyed by canonical slug.
// Used by like_handler.php and Profile.php so likes/comments can render
// a nice card (name, type, image, link) from just a slug.

$SPECIES_META = [
    'ElangJawa' => [
        'name' => 'Elang Jawa',
        'type' => 'Fauna',
        'link' => 'ElangJawa2.php',
        'img'  => 'images/elang_jawa.jpg',
    ],
    'HarimauSumatra' => [
        'name' => 'Harimau Sumatera',
        'type' => 'Fauna',
        'link' => 'HarimauSumatra2.php',
        'img'  => 'images/harimau_sumatera.jpg',
    ],
    'Bekantan' => [
        'name' => 'Bekantan',
        'type' => 'Fauna',
        'link' => 'Bekantan2.php',
        'img'  => 'images/bekantan.jpg',
    ],
    'Komodo' => [
        'name' => 'Komodo',
        'type' => 'Fauna',
        'link' => 'komodo2.php',
        'img'  => 'images/komodo.jpg',
    ],
    'Kakatua' => [
        'name' => 'Kakatua Raja',
        'type' => 'Fauna',
        'link' => 'Kakatua.php',
        'img'  => 'images/kakatua_raja.jpg',
    ],
    'KukangJawa' => [
        'name' => 'Kukang Jawa',
        'type' => 'Fauna',
        'link' => 'KukangJawa.php',
        'img'  => 'images/kukang_jawa.jpg',
    ],
    'Burung-Merak' => [
        'name' => 'Merak Hijau',
        'type' => 'Fauna',
        'link' => 'Burung-Merak.php',
        'img'  => 'images/merak_hijau.jpg',
    ],
    'RusaTimor' => [
        'name' => 'Rusa Timor',
        'type' => 'Fauna',
        'link' => 'RusaTimor.php',
        'img'  => 'images/rusa_timor.jpg',
    ],
    'AnggrekHitam' => [
        'name' => 'Anggrek Hitam',
        'type' => 'Flora',
        'link' => 'AnggrekHitam.php',
        'img'  => 'images/anggrek_hitam.jpg',
    ],
    'KantongSemar' => [
        'name' => 'Kantong Semar',
        'type' => 'Flora',
        'link' => 'KantongSemar2.php',
        'img'  => 'images/kantong_semar.jpg',
    ],
    'Rafflesia' => [
        'name' => 'Padma Raksasa',
        'type' => 'Flora',
        'link' => 'Rafflesia2.php',
        'img'  => 'images/padma_raksasa.jpg',
    ],
    'PohonEboni' => [
        'name' => 'Pohon Eboni',
        'type' => 'Flora',
        'link' => 'PohonEboni.php',
        'img'  => 'images/pohon_eboni.jpg',
    ],
];

/**
 * Look up metadata for a slug, with a safe fallback so the UI never breaks.
 */
function get_species_meta($slug) {
    global $SPECIES_META;
    if (isset($SPECIES_META[$slug])) {
        return $SPECIES_META[$slug];
    }
    return [
        'name' => $slug,
        'type' => '',
        'link' => $slug . '.php',
        'img'  => 'https://via.placeholder.com/300x200?text=' . urlencode($slug),
    ];
}
?>
