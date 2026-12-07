<?php
/**
 * Kumpulan ikon garis (feather-style) yang dapat dipakai ulang.
 */
function icon_svg($name, $class = '', $size = 20)
{
    $paths = array(
        'home' => '<path d="M3 9.5 12 3l9 6.5V20a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 20z"/><path d="M9 21.5v-8h6v8"/>',
        'cart' => '<circle cx="9" cy="20.5" r="1.4"/><circle cx="18" cy="20.5" r="1.4"/><path d="M2 3h3l2.4 12.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21.7 7H6"/>',
        'menu' => '<path d="M4 4.5h7a3 3 0 0 1 3 3V21a2.5 2.5 0 0 0-2.5-2.5H4z"/><path d="M20 4.5h-3a3 3 0 0 0-3 3V21a2.5 2.5 0 0 1 2.5-2.5H20z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15.5v2.5"/><path d="M11.5 11v7"/><path d="M16 13.5v4.5"/><path d="M20.5 7v11"/>',
        'settings' => '<circle cx="12" cy="12" r="3.2"/><path d="M19.4 14.4a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.11-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.64 8.9a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34H9a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87V9a1.7 1.7 0 0 0 1.55 1H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.55 1z"/>',
        'logout' => '<path d="M9.5 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4.5"/><path d="m16 16.5 4.5-4.5L16 7.5"/><path d="M20.5 12H9"/>',
        'calendar' => '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5"/><path d="M16 2.5v4M8 2.5v4M3 9.5h18"/>',
        'receipt' => '<path d="M14 2.5H6a2 2 0 0 0-2 2v17l2.7-1.8L9.4 21l2.6-1.7L14.6 21l2.7-1.8 2.7 1.8v-17a2 2 0 0 0-2-2h-2z"/><path d="M14 2.5v5h5"/><path d="M8 12h8M8 16h5"/>',
        'wallet' => '<rect x="2" y="5.5" width="20" height="15" rx="2.5"/><path d="M2 9.5h20"/><path d="M16.5 14.5h2.5"/>',
        'trending' => '<path d="m22 6-8.5 8.5-4-4L2 18"/><path d="M16.5 6H22v5.5"/>',
        'star' => '<path d="m12 2.8 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5L2.6 9.6l6.5-.9z"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.1-4.1"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'trash' => '<path d="M3.5 6.5h17"/><path d="M8 6.5V4.5a1.5 1.5 0 0 1 1.5-1.5h5A1.5 1.5 0 0 1 16 4.5v2"/><path d="M18.5 6.5 17.4 20a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8L5.5 6.5"/><path d="M10 10.5v7M14 10.5v7"/>',
        'edit' => '<path d="M12 20.5h9"/><path d="M16.6 3.9a2.1 2.1 0 0 1 3 3L7.3 19.2l-4 1 1-4z"/>',
        'check' => '<path d="m4.5 12.5 5 5 10-11"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9.5"/><path d="m7.5 12.5 3 3 6-6.5"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'arrow-right' => '<path d="M4 12h16"/><path d="m14.5 6.5 5.5 5.5-5.5 5.5"/>',
        'arrow-left' => '<path d="M20 12H4"/><path d="M9.5 6.5 4 12l5.5 5.5"/>',
        'download' => '<path d="M21 15.5v3.5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3.5"/><path d="m7.5 10.5 4.5 4.5 4.5-4.5"/><path d="M12 2.5V15"/>',
        'printer' => '<path d="M6.5 8V2.5h11V8"/><path d="M6.5 18H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-1.5"/><rect x="6.5" y="14" width="11" height="7.5" rx="1"/>',
        'upload' => '<path d="M21 15.5v3.5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3.5"/><path d="m7.5 8 4.5-4.5L16.5 8"/><path d="M12 3.5V16"/>',
        'eye' => '<path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="2.7"/>',
        'eye-off' => '<path d="M3 3l18 18"/><path d="M10.6 6.1A10.9 10.9 0 0 1 12 5.5c6.5 0 10 6.5 10 6.5a18 18 0 0 1-3.2 4"/><path d="M6.6 6.6C3.6 8.4 2 12 2 12s3.5 6.5 10 6.5a10.6 10.6 0 0 0 4.2-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'filter' => '<path d="M3 5h18l-7 8.5V21l-4-2v-5.5z"/>',
        'package' => '<path d="m12 2.5 9 4.7v9.6l-9 4.7-9-4.7V7.2z"/><path d="m3.3 7.3 8.7 4.5 8.7-4.5"/><path d="M12 21.5v-9.7"/><path d="m7.5 4.9 9 4.6"/>',
        'alert' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 7.5V13"/><path d="M12 16.5h.01"/>',
        'chevron-left' => '<path d="m15 5-7 7 7 7"/>',
        'chevron-right' => '<path d="m9 5 7 7-7 7"/>',
        'chevron-down' => '<path d="m5 9 7 7 7-7"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
        'lock' => '<rect x="4" y="10.5" width="16" height="11" rx="2.5"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 7v5.2l3.4 2"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2.5"/><circle cx="8.5" cy="8.5" r="1.8"/><path d="m21 15-5-5L5 21"/>',
        'coffee' => '<path d="M18 8h1a3 3 0 0 1 0 6h-1"/><path d="M3 8h15v5a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6z"/><path d="M7 2.5v2.5M11 2.5v2.5M15 2.5v2.5"/>',
        'sparkle' => '<path d="M12 2.5c.6 5 2.7 7.1 7.7 7.7-5 .6-7.1 2.7-7.7 7.7-.6-5-2.7-7.1-7.7-7.7 5-.6 7.1-2.7 7.7-7.7z"/><path d="M19 16.5c.3 2 1 2.7 3 3-2 .3-2.7 1-3 3-.3-2-1-2.7-3-3 2-.3 2.7-1 3-3z"/>',
        'menu-bars' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'info' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 16.5V11"/><path d="M12 7.5h.01"/>',
        'refresh' => '<path d="M21 12a9 9 0 0 1-15.5 6.2L3 15.5"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8.5"/><path d="M3 20v-4.5h4.5M21 4v4.5h-4.5"/>',
        'tag' => '<path d="M20.6 13.4 12.4 21.6a2 2 0 0 1-2.8 0L2.4 14.4a2 2 0 0 1-.6-1.4V4a2 2 0 0 1 2-2h9a2 2 0 0 1 1.4.6l6.4 6.4a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.4"/>',
        'check-square' => '<path d="M9 11.5l2 2 4-4.5"/><path d="M20.5 12v7a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-14a2 2 0 0 1 2-2H15"/>',
    );

    if (!isset($paths[$name])) {
        $name = 'info';
    }
    $classAttr = $class ? ' class="' . htmlspecialchars($class, ENT_QUOTES) . '"' : '';
    return '<svg' . $classAttr . ' width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}
