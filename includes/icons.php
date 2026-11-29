<?php

function gk_icon($name)
{
    $icons = [
        'search' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="M16 16.5 20 20.5"/></svg>',
        'heart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 19.4S5.2 15.2 5.2 10.4A3.7 3.7 0 0 1 12 8.2a3.7 3.7 0 0 1 6.8 2.2c0 4.8-6.8 9-6.8 9z"/></svg>',
        'user' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="3.1"/><path d="M5.2 19.2c1.3-2.8 3.5-4.2 6.8-4.2s5.5 1.4 6.8 4.2"/></svg>',
        'cart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h2.2l1.7 9.2h10.4l1.8-6.4H8"/><circle cx="10" cy="19" r="1.3" fill="currentColor" stroke="none"/><circle cx="17" cy="19" r="1.3" fill="currentColor" stroke="none"/></svg>',
        'pin' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 21s6-5.2 6-10a6 6 0 1 0-12 0c0 4.8 6 10 6 10z"/><circle cx="12" cy="11" r="2.1"/></svg>',
        'leaf' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 19C8 8 14 5 20 4c-.2 8-4 14-14 15 0 0 1.2-3.2 3.2-5.2"/></svg>',
        'pot' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M8 10h8l-.8 8.2a2 2 0 0 1-2 .8h-2.4a2 2 0 0 1-2-.8L8 10z"/><path d="M7 10h10"/><path d="M12 10V6"/><path d="M12 6c2 0 3-1.2 3.4-2.4"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 3.5 19 6.2v5.3c0 4.4-2.9 7.4-7 8.9-4.1-1.5-7-4.5-7-8.9V6.2L12 3.5z"/><path d="M9 12.1 11 14.2 15.2 9.8"/></svg>',
        'truck' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7.5h11v8H3z"/><path d="M14 10.5h4.2L21 14v1.5h-7"/><circle cx="7" cy="17.5" r="1.5"/><circle cx="17.2" cy="17.5" r="1.5"/></svg>',
        'home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M4 11.2 12 4.5l8 6.7V20a1 1 0 0 1-1 1h-5.2v-5.4H10.2V21H5a1 1 0 0 1-1-1v-8.8z"/></svg>',
        'grid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="6.5" height="6.5" rx="1.4"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.4"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.4"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.4"/></svg>',
        'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5 9.2 17 19 7"/></svg>',
        'star' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3.6 14.5 9l5.9.6-4.5 3.9 1.4 5.7L12 16.8 6.7 19.2 8.1 13.5 3.6 9.6 9.5 9 12 3.6z"/></svg>',
        'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7.5h16v10H4z"/><path d="m5 8 7 6 7-6"/></svg>',
    ];

    return $icons[$name] ?? '';
}

function gk_logo()
{
    return '<span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="M9 14h4.4l2.3 16.2h17.6l2.9-11.4H17.2" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="19.5" cy="35.2" r="2.2" fill="currentColor"/><circle cx="31.2" cy="35.2" r="2.2" fill="currentColor"/><path d="M31 7.5c3.4 2.2 4.2 5.6 1.8 8.8-3.4-.4-6.6-2.8-7.6-6 2-1.6 3.8-2.6 5.8-2.8z" fill="#168443"/><path d="M31.2 8.2c.4 3.2-.8 5.6-2.6 7" stroke="#075B35" stroke-width="1.4" stroke-linecap="round"/></svg></span>';
}
