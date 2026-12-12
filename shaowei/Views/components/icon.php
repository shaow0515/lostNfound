<?php
// Module owner: Ng Shao Wei.
    $paths = [
        'box' =>
            '<path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10M7.5 5 17 9"/>',
        'search' =>
            '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'match' =>
            '<circle cx="8" cy="8" r="5"/><circle cx="16" cy="16" r="5"/><path d="m10 14 4-4"/>',
        'guide' =>
            '<path d="M4 3h12l4 4v14H4V3Z"/><path d="M15 3v5h5M8 12h8M8 16h6"/>',
        'image' =>
            '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 5-5 4 4 4-6 5 7"/>',
        'edit' =>
            '<path d="m16 3 5 5L9 20l-6 1 1-6L16 3Z"/><path d="m13 6 5 5"/>',
        'archive' => '<path d="M4 8h16v13H4V8ZM3 3h18v5H3V3ZM9 12h6"/>',
        'place' =>
            '<path d="M19 10c0 6-7 11-7 11S5 16 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
    ];
?>
<svg
    class="icon"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.65"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
><?= $paths[$name ?? 'box'] ?? $paths['box'] ?></svg>
