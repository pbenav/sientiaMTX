@props(['team' => null])

@php
    $accentColor = null;
    if ($team && !empty($team->settings['markdown_accent_color'])) {
        $accentColor = $team->settings['markdown_accent_color'];
    }
    if (!$accentColor) {
        $accentColor = \App\Models\Setting::get('markdown_accent_color', '#7c3aed');
    }
    
    // Convert hex to rgb
    $hex = ltrim($accentColor, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    // Darker hover color (approx 15% darker)
    $rDark = max(0, min(255, (int)($r * 0.82)));
    $gDark = max(0, min(255, (int)($g * 0.82)));
    $bDark = max(0, min(255, (int)($b * 0.82)));
    $accentDark = sprintf("#%02x%02x%02x", $rDark, $gDark, $bDark);
@endphp

<style id="team-dynamic-theme">
    :root {
        --team-primary: {{ $accentColor }};
        --team-primary-rgb: {{ $r }}, {{ $g }}, {{ $b }};
        --team-primary-hover: {{ $accentDark }};
    }

    @if($team && !empty($team->settings['markdown_accent_color']))
    /* Adapt buttons, badges, links and highlights to Team Primary Accent */
    .bg-violet-600 {
        background-color: var(--team-primary) !important;
    }
    .hover\:bg-violet-500:hover,
    .hover\:bg-violet-600:hover,
    .hover\:bg-violet-700:hover {
        background-color: var(--team-primary-hover) !important;
    }
    .text-violet-600,
    .text-violet-700 {
        color: var(--team-primary) !important;
    }
    .dark .dark\:text-violet-400 {
        color: rgba(var(--team-primary-rgb), 0.9) !important;
    }
    .hover\:text-violet-600:hover,
    .hover\:text-violet-700:hover,
    .dark .dark\:hover\:text-violet-300:hover,
    .dark .dark\:hover\:text-violet-400:hover {
        color: var(--team-primary-hover) !important;
    }
    .border-violet-500,
    .border-violet-600 {
        border-color: var(--team-primary) !important;
    }
    .hover\:border-violet-500:hover,
    .hover\:border-violet-600:hover {
        border-color: var(--team-primary-hover) !important;
    }
    .focus\:ring-violet-500:focus,
    .focus-within\:ring-violet-500:focus-within {
        --tw-ring-color: rgba(var(--team-primary-rgb), 0.4) !important;
    }
    .focus\:border-violet-500:focus,
    .focus-within\:border-violet-500:focus-within {
        border-color: var(--team-primary) !important;
    }
    .shadow-violet-500\/20,
    .shadow-violet-500\/25,
    .shadow-violet-500\/30,
    .shadow-violet-600\/20,
    .shadow-violet-600\/30 {
        --tw-shadow-color: rgba(var(--team-primary-rgb), 0.25) !important;
    }
    .bg-violet-50 {
        background-color: rgba(var(--team-primary-rgb), 0.08) !important;
    }
    .dark .dark\:bg-violet-950\/30,
    .dark .dark\:bg-violet-900\/20,
    .dark .dark\:bg-violet-900\/30 {
        background-color: rgba(var(--team-primary-rgb), 0.15) !important;
    }
    .border-violet-100,
    .border-violet-200 {
        border-color: rgba(var(--team-primary-rgb), 0.2) !important;
    }
    .peer-checked\:bg-violet-600:checked ~ div,
    input:checked ~ .peer-checked\:bg-violet-600 {
        background-color: var(--team-primary) !important;
    }

    /* Adapt Microsites (pink/rose palette) to Team Theme when inside team context */
    .bg-pink-600,
    .bg-pink-500 {
        background-color: var(--team-primary) !important;
    }
    .hover\:bg-pink-500:hover,
    .hover\:bg-pink-600:hover,
    .hover\:bg-pink-700:hover {
        background-color: var(--team-primary-hover) !important;
    }
    .text-pink-500,
    .text-pink-600,
    .text-pink-700 {
        color: var(--team-primary) !important;
    }
    .dark .dark\:text-pink-400,
    .dark .dark\:text-pink-300 {
        color: rgba(var(--team-primary-rgb), 0.9) !important;
    }
    .hover\:text-pink-600:hover,
    .hover\:text-pink-700:hover,
    .dark .dark\:hover\:text-pink-300:hover,
    .dark .dark\:hover\:text-pink-400:hover,
    .group:hover .group-hover\:text-pink-600,
    .group\/title:hover .group-hover\/title\:text-pink-600 {
        color: var(--team-primary-hover) !important;
    }
    .border-pink-500,
    .border-pink-600 {
        border-color: var(--team-primary) !important;
    }
    .hover\:border-pink-500:hover,
    .hover\:border-pink-600:hover,
    .hover\:border-pink-300:hover {
        border-color: var(--team-primary-hover) !important;
    }
    .focus\:ring-pink-500:focus,
    .focus\:ring-pink-500\/20:focus,
    .focus-within\:ring-pink-500:focus-within,
    .focus-within\:ring-pink-500\/20:focus-within {
        --tw-ring-color: rgba(var(--team-primary-rgb), 0.4) !important;
    }
    .focus\:border-pink-500:focus,
    .focus-within\:border-pink-500:focus-within {
        border-color: var(--team-primary) !important;
    }
    .shadow-pink-500\/20,
    .shadow-pink-500\/30,
    .shadow-pink-600\/20 {
        --tw-shadow-color: rgba(var(--team-primary-rgb), 0.25) !important;
    }
    .bg-pink-50,
    .bg-pink-100 {
        background-color: rgba(var(--team-primary-rgb), 0.1) !important;
    }
    .dark .dark\:bg-pink-950\/30,
    .dark .dark\:bg-pink-950\/20,
    .dark .dark\:bg-pink-900\/20,
    .dark .dark\:bg-pink-900\/30,
    .dark .dark\:bg-pink-900\/40,
    .dark .dark\:bg-pink-500\/10,
    .dark .dark\:bg-pink-500\/20 {
        background-color: rgba(var(--team-primary-rgb), 0.18) !important;
    }
    .border-pink-100,
    .border-pink-200 {
        border-color: rgba(var(--team-primary-rgb), 0.25) !important;
    }
    .peer-checked\:bg-pink-500:checked ~ div,
    input:checked ~ .peer-checked\:bg-pink-500 {
        background-color: var(--team-primary) !important;
    }

    /* Adapt Appointments (cyan/indigo palette) to Team Theme when inside team context */
    .bg-cyan-600,
    .bg-cyan-500 {
        background-color: var(--team-primary) !important;
    }
    .hover\:bg-cyan-500:hover,
    .hover\:bg-cyan-600:hover,
    .hover\:bg-cyan-700:hover {
        background-color: var(--team-primary-hover) !important;
    }
    .text-cyan-500,
    .text-cyan-600,
    .text-cyan-700 {
        color: var(--team-primary) !important;
    }
    .dark .dark\:text-cyan-400,
    .dark .dark\:text-cyan-300 {
        color: rgba(var(--team-primary-rgb), 0.9) !important;
    }
    .hover\:text-cyan-500:hover,
    .hover\:text-cyan-600:hover,
    .hover\:text-cyan-700:hover,
    .dark .dark\:hover\:text-cyan-300:hover,
    .dark .dark\:hover\:text-cyan-400:hover,
    .group:hover .group-hover\:text-cyan-600,
    .group-hover\:text-cyan-500 {
        color: var(--team-primary-hover) !important;
    }
    .border-cyan-500,
    .border-cyan-600 {
        border-color: var(--team-primary) !important;
    }
    .hover\:border-cyan-500:hover,
    .hover\:border-cyan-600:hover {
        border-color: var(--team-primary-hover) !important;
    }
    .focus\:ring-cyan-500:focus,
    .focus\:ring-cyan-500\/20:focus,
    .focus-within\:ring-cyan-500:focus-within,
    .focus-within\:ring-cyan-500\/20:focus-within {
        --tw-ring-color: rgba(var(--team-primary-rgb), 0.4) !important;
    }
    .focus\:border-cyan-500:focus,
    .focus-within\:border-cyan-500:focus-within {
        border-color: var(--team-primary) !important;
    }
    .shadow-cyan-500\/20,
    .shadow-cyan-500\/30,
    .shadow-cyan-600\/20 {
        --tw-shadow-color: rgba(var(--team-primary-rgb), 0.25) !important;
    }
    .bg-cyan-50,
    .bg-cyan-100 {
        background-color: rgba(var(--team-primary-rgb), 0.1) !important;
    }
    .dark .dark\:bg-cyan-950\/30,
    .dark .dark\:bg-cyan-950\/20,
    .dark .dark\:bg-cyan-900\/20,
    .dark .dark\:bg-cyan-900\/30,
    .dark .dark\:bg-cyan-500\/10,
    .dark .dark\:bg-cyan-500\/20 {
        background-color: rgba(var(--team-primary-rgb), 0.18) !important;
    }
    .border-cyan-100,
    .border-cyan-150,
    .border-cyan-200 {
        border-color: rgba(var(--team-primary-rgb), 0.25) !important;
    }
    .peer-checked\:bg-cyan-600:checked ~ div,
    input:checked ~ .peer-checked\:bg-cyan-600 {
        background-color: var(--team-primary) !important;
    }
    @endif
</style>
