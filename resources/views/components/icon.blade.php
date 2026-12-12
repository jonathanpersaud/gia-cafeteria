@props(['name'])
@php
$paths = [
    'dashboard' => '<path d="M4 13h6V4H4zM14 20h6v-9h-6zM4 20h6v-4H4zM14 4v4h6V4z"></path>',
    'students' => '<circle cx="12" cy="8" r="4"></circle><path d="M4 21c1-4 4-6 8-6s7 2 8 6"></path>',
    'families' => '<circle cx="9" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M3 20c.8-3.5 3-5 6-5s5.2 1.5 6 5M14 15c3 0 5 1.4 6 4"></path>',
    'upload' => '<path d="M12 16V4M6 10l6-6 6 6M4 20h16"></path>',
    'labels' => '<path d="M4 6h2v12H4zM8 6h1v12H8zM11 6h3v12h-3zM16 6h1v12h-1zM19 6h1v12h-1z"></path>',
    'vendors' => '<path d="M3 9l2-5h14l2 5M4 9h16v11H4zM9 20v-6h6v6"></path>',
    'ledger' => '<path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"></path>',
    'mail' => '<path d="M3 6h18v12H3z"></path><path d="M3 7l9 6 9-6"></path>',
    'settings' => '<circle cx="12" cy="12" r="3"></circle><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"></path>',
    'audit' => '<path d="M12 8v5l3 2"></path><circle cx="12" cy="12" r="9"></circle>',
    'topup' => '<path d="M12 5v14M5 12h14"></path>',
    'transfer' => '<path d="M9 14L4 9l5-5"></path><path d="M4 9h11a5 5 0 010 10h-3"></path>',
    'holds' => '<circle cx="12" cy="12" r="9"></circle><path d="M8 12h8"></path>',
    'cashup' => '<rect x="3" y="6" width="18" height="12" rx="2"></rect><circle cx="12" cy="12" r="3"></circle>',
    'voids' => '<path d="M9 14L4 9l5-5"></path><path d="M4 9h11a5 5 0 010 10h-3"></path>',
    'reports' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"></path>',
    'items' => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"></path>',
    'lookup' => '<circle cx="12" cy="8" r="4"></circle><path d="M4 21c1-4 4-6 8-6s7 2 8 6"></path>',
    'staff' => '<circle cx="9" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M3 20c.8-3.5 3-5 6-5s5.2 1.5 6 5M14 15c3 0 5 1.4 6 4"></path>',
    'counter' => '<rect x="3" y="6" width="18" height="12" rx="2"></rect><circle cx="12" cy="12" r="3"></circle>',
];
@endphp
<svg viewBox="0 0 24 24" aria-hidden="true" {{ $attributes }}>{!! $paths[$name] ?? '' !!}</svg>
