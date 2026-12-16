@php
    $ikon = $ikon ?? 'server';
    $stroke = 'currentColor';
    $common = 'viewBox="0 0 64 64" fill="none" stroke="'.$stroke.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
    $svgs = [
        'server' => '<svg '.$common.'><rect x="12" y="14" width="40" height="12" rx="2"/><rect x="12" y="30" width="40" height="12" rx="2"/><rect x="12" y="46" width="40" height="12" rx="2"/><circle cx="18" cy="20" r="1.5" fill="'.$stroke.'"/><circle cx="18" cy="36" r="1.5" fill="'.$stroke.'"/><circle cx="18" cy="52" r="1.5" fill="'.$stroke.'"/></svg>',
        'shield' => '<svg '.$common.'><path d="M32 8L52 16v16c0 12-8 20-20 24-12-4-20-12-20-24V16L32 8z"/><circle cx="32" cy="30" r="6"/><path d="M32 24v3M29 30h6"/></svg>',
        'ethernet' => '<svg '.$common.'><rect x="18" y="22" width="28" height="20" rx="3"/><path d="M24 22v-6h16v6"/><path d="M26 34h4v6h-4zM30 34h4v6h-4zM34 34h4v6h-4z"/></svg>',
        'globe' => '<svg '.$common.'><circle cx="32" cy="32" r="22"/><ellipse cx="32" cy="32" rx="10" ry="22"/><path d="M10 32h44M14 20h36M14 44h36"/></svg>',
        'wifi' => '<svg '.$common.'><path d="M32 48h.01"/><path d="M22 38a14 14 0 0120 0"/><path d="M14 30a26 26 0 0136 0"/><path d="M6 22a38 38 0 0152 0"/></svg>',
        'speed' => '<svg '.$common.'><path d="M32 10a22 22 0 100 44 22 22 0 000-44z"/><path d="M32 32l8-8"/><circle cx="32" cy="32" r="3" fill="'.$stroke.'"/></svg>',
        'support' => '<svg '.$common.'><path d="M18 28a14 14 0 0128 0v8H18v-8z"/><path d="M18 36v6a4 4 0 004 4h2"/><path d="M46 36v6a4 4 0 01-4 4h-2"/></svg>',
        'router' => '<svg '.$common.'><rect x="10" y="28" width="44" height="18" rx="3"/><path d="M18 28v-8a14 14 0 0128 0v8"/><circle cx="20" cy="37" r="1.5" fill="'.$stroke.'"/><circle cx="26" cy="37" r="1.5" fill="'.$stroke.'"/></svg>',
    ];
@endphp
{!! $svgs[$ikon] ?? $svgs['server'] !!}
