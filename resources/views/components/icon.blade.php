@props(['name'])
@php
$paths = [
    'home' => 'M3 11.5 12 4l9 7.5M5 10v10h5v-6h4v6h5V10',
    'pencil' => 'M4 20h4L19 9l-4-4L4 16v4ZM13.5 6.5l4 4',
    'edit' => 'M11 5H5v14h14v-6M18.5 3.5l2 2L12 14l-3 1 1-3 8.5-8.5Z',
    'table' => 'M4 5h16v14H4zM4 10h16M10 10v9',
    'printer' => 'M7 9V4h10v5M7 17H4v-7h16v7h-3M7 14h10v6H7z',
    'check' => 'M9 5h6v3H9zM9 6H5v14h14V6h-4M8.5 14l2.5 2.5 4.5-5',
    'calendar' => 'M5 6h14v14H5zM5 10h14M9 4v4M15 4v4',
    'chart' => 'M4 20h16M7 17v-5M12 17V7M17 17v-8',
    'users' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM3 20c0-3.5 2.7-6 6-6s6 2.5 6 6M16 4.5a3.5 3.5 0 0 1 0 6.5M18 14.5c2 .8 3 2.8 3 5.5',
    'user' => 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM5 21c0-4 3-7 7-7s7 3 7 7',
    'book' => 'M5 4h13v16H7a2 2 0 0 1-2-2V4Zm0 14a2 2 0 0 1 2-2h11',
    'upload' => 'M12 16V4M7 9l5-5 5 5M4 17v3h16v-3',
    'sun' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
    'cog' => 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6ZM12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1',
    'list' => 'M9 6h11M9 12h11M9 18h11M4 6h1M4 12h1M4 18h1',
    'menu' => 'M4 6h16M4 12h16M4 18h16',
    'back' => 'M15 5l-7 7 7 7',
    'chevron' => 'M9 5l7 7-7 7',
    'eye' => 'M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12ZM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z',
];
@endphp
<svg {{ $attributes->merge(['class' => 'size-6 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? '' }}"/></svg>
