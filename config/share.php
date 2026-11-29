<?php

return [
    // Akun Instagram tetap platform yang selalu diingatkan untuk di-tag di tombol "Share ke Instagram"
    // (halaman Results), setelah akun Instagram milik event itu sendiri (kolom events.instagram, diisi di
    // Admin → Event). Pisahkan dengan koma, tanpa "@".
    'instagram_tags' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('SHARE_IG_TAGS', 'frame_blademagz'))
    ))),
];
