@extends('layouts.public_microsites')

@section('title', __('Microsites Directory'))

@section('styles')
<style>
@media print {
    pre,code,pre *,code *,.prose pre,.prose code{background-color:transparent!important;color:#000!important}
    div[class*=bg-gray-8],div[class*=bg-gray-9],div[class*=bg-slate-8],div[class*=bg-slate-9],div[style*=background],.prose div,.markdown-body div,.bg-gray-800,.bg-gray-900,.dark\:bg-gray-800,.dark\:bg-gray-900{background-color:transparent!important}
    pre,.prose pre{border:1px solid #cbd5e1!important;border-radius:0.25rem!important;white-space:pre-wrap!important;word-break:break-all!important;padding:0.5rem!important}
    code,.prose code{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace!important}
}
#map {
    height: 100%;
    width: 100%;
    min-height: 260px;
}
footer {
    display: none !important;
}
</style>
@endsection

@section('content')
<div x-data="{
        viewMode: 'list',
        mapMode: 'compact'
     }"
     x-on:show-map.window="viewMode = 'map'; if (mapMode === 'hidden') mapMode = 'compact';"
     x-effect="viewMode; mapMode; $nextTick(() => setTimeout(() => window.dispatchEvent(new CustomEvent('update-map-size')), 120));"
     class="flex-grow grid grid-cols-1 lg:grid-cols-12 overflow-hidden h-[calc(100vh-4rem)] relative">

    {{-- ZONA PRINCIPAL (75% - 100%): Cabecera, filtros por carpeta/equipo/agrupación y Cards grandes con QR --}}
    <div :class="[
            viewMode === 'list' ? 'flex' : 'hidden lg:flex',
            mapMode === 'hidden' ? 'lg:col-span-12' : (mapMode === 'expanded' ? 'lg:col-span-7' : 'lg:col-span-9')
         ]"
         class="min-h-0 flex-col h-full bg-gray-50/70 dark:bg-gray-950 transition-all duration-200 overflow-hidden">

        {{-- Cabecera + Filtros --}}
        <div class="shrink-0 bg-white dark:bg-gray-900 border-b border-gray-200/80 dark:border-gray-800 px-5 lg:px-7 py-4 shadow-sm z-10 space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-black tracking-tight text-gray-900 dark:text-white heading-font flex items-center gap-2">
                        <span>{{ __('Public Directory') }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400">
                            {{ $microsites->total() }}
                        </span>
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                        {{ __('Explore the web pages and resources published by our teams.') }}
                    </p>
                </div>

                {{-- Botón rápido para mostrar mapa si está oculto (Desktop) --}}
                <button type="button"
                        x-show="mapMode === 'hidden'" x-cloak
                        @click="mapMode = 'compact'"
                        class="hidden lg:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-pink-50 dark:bg-pink-950/40 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-800/40 hover:bg-pink-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <span>Mostrar mapa ({{ $mapMicrosites->count() }})</span>
                </button>
            </div>

            {{-- Buscador + Equipo + Agrupación --}}
            <form action="{{ route('public.microsites.directory') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                @if(!empty($selectedFolder))
                    <input type="hidden" name="folder" value="{{ $selectedFolder }}">
                @endif

                <div class="relative md:col-span-5">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" name="q" id="search-input"
                           placeholder="Buscar micrositio, ciudad, carpeta o equipo..."
                           value="{{ request('q') }}"
                           class="w-full pl-9 pr-4 py-2 bg-gray-100/80 dark:bg-gray-800 border border-transparent focus:border-pink-500 focus:bg-white dark:focus:bg-gray-950 focus:ring-2 focus:ring-pink-500/20 rounded-xl text-xs font-semibold text-gray-900 dark:text-white outline-none transition-all placeholder-gray-400">
                </div>

                @if($teams->count() > 1)
                    <div class="md:col-span-3">
                        <select name="team" onchange="this.form.submit()"
                                class="w-full py-2 px-3 bg-gray-100/80 dark:bg-gray-800 border border-transparent focus:border-pink-500 rounded-xl text-xs font-semibold text-gray-700 dark:text-gray-200 outline-none">
                            <option value="">Todos los equipos</option>
                            @foreach($teams as $t)
                                <option value="{{ $t->id }}" {{ (string) $selectedTeam === (string) $t->id ? 'selected' : '' }}>
                                    {{ $t->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="{{ $teams->count() > 1 ? 'md:col-span-3' : 'md:col-span-5' }}">
                    <select name="group" onchange="this.form.submit()"
                            class="w-full py-2 px-3 bg-gray-100/80 dark:bg-gray-800 border border-transparent focus:border-pink-500 rounded-xl text-xs font-semibold text-gray-700 dark:text-gray-200 outline-none">
                        <option value="none" {{ $groupBy === 'none' ? 'selected' : '' }}>Vista: Tarjetas sin agrupar</option>
                        <option value="folder" {{ $groupBy === 'folder' ? 'selected' : '' }}>Agrupar por carpeta / temática</option>
                        <option value="team" {{ $groupBy === 'team' ? 'selected' : '' }}>Agrupar por equipo</option>
                        <option value="user" {{ $groupBy === 'user' ? 'selected' : '' }}>Agrupar por usuario / autor</option>
                    </select>
                </div>

                <div class="md:col-span-1 flex items-center gap-1.5">
                    <button type="submit"
                            class="w-full py-2 px-3 rounded-xl bg-pink-600 hover:bg-pink-500 text-white text-xs font-black transition-colors shadow-sm">
                        Ir
                    </button>
                </div>
            </form>

            {{-- Pills de Carpetas Temáticas --}}
            @if($folders->isNotEmpty())
                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 custom-scrollbar">
                    @php
                        $baseQueryParams = array_filter([
                            'q'     => request('q'),
                            'team'  => $selectedTeam,
                            'group' => $groupBy !== 'none' ? $groupBy : null,
                        ]);
                    @endphp
                    <a href="{{ route('public.microsites.directory', $baseQueryParams) }}"
                       class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold border transition-all
                            {{ empty($selectedFolder)
                                ? 'bg-pink-600 text-white border-pink-600 shadow-sm'
                                : 'bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-pink-300' }}">
                        <span>Todas las temáticas</span>
                    </a>

                    @foreach($folders as $folder)
                        @php $isFolderActive = (string) $selectedFolder === (string) $folder->id; @endphp
                        <a href="{{ route('public.microsites.directory', array_merge($baseQueryParams, ['folder' => $folder->id])) }}"
                           class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold border transition-all
                                {{ $isFolderActive
                                    ? 'text-white shadow-sm'
                                    : 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-gray-700 hover:border-gray-300' }}"
                           style="{{ $isFolderActive ? "background-color: {$folder->color}; border-color: {$folder->color};" : '' }}">
                            <span>{{ $folder->icon ?: '📁' }}</span>
                            <span>{{ $folder->name }}</span>
                            <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $isFolderActive ? 'bg-white/25 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">
                                {{ $folder->published_microsites_count }}
                            </span>
                        </a>
                    @endforeach

                    @if(request()->hasAny(['q', 'folder', 'team']) || $groupBy !== 'none')
                        <a href="{{ route('public.microsites.directory') }}"
                           class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold text-gray-400 hover:text-red-500 transition-colors ml-auto">
                            ✕ Limpiar
                        </a>
                    @endif
                </div>
            @endif
        </div>

        {{-- Listado / Grid de Cards grandes --}}
        <div id="microsites-list" class="flex-grow min-h-0 overflow-y-auto p-5 lg:p-7 space-y-8 custom-scrollbar">
            @if($microsites->isEmpty())
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-12 text-center max-w-lg mx-auto mt-8">
                    <p class="text-4xl mb-3">🌐</p>
                    <p class="text-base font-black text-gray-800 dark:text-gray-100">{{ __('No microsites') }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ __('No public microsites currently available.') }}</p>
                    @if(request()->hasAny(['q', 'folder', 'team']))
                        <a href="{{ route('public.microsites.directory') }}"
                           class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-xl bg-pink-600 text-white text-xs font-black hover:bg-pink-500">
                            Ver todos los micrositios
                        </a>
                    @endif
                </div>
            @elseif($groupBy !== 'none')
                @php
                    $groupedItems = $microsites->getCollection()->groupBy(function ($m) use ($groupBy) {
                        return match ($groupBy) {
                            'folder' => $m->folder ? 'f_' . $m->folder->id : 'f_none',
                            'team'   => 't_' . $m->team_id,
                            'user'   => $m->user ? 'u_' . $m->user_id : 'u_none',
                        };
                    });
                @endphp

                @foreach($groupedItems as $groupKey => $items)
                    @php
                        $first = $items->first();
                        if ($groupBy === 'folder') {
                            $grpIcon  = $first->folder?->icon ?: '📄';
                            $grpTitle = $first->folder?->name ?: 'Sin carpeta temática';
                            $grpSub   = $first->folder?->description;
                            $grpColor = $first->folder?->color ?: '#64748b';
                        } elseif ($groupBy === 'team') {
                            $grpIcon  = '🏢';
                            $grpTitle = $first->team?->name ?: 'Equipo';
                            $grpSub   = null;
                            $grpColor = '#ec4899';
                        } else {
                            $grpIcon  = '👤';
                            $grpTitle = $first->user?->name ?: 'Autor sin asignar';
                            $grpSub   = $first->team?->name;
                            $grpColor = '#8b5cf6';
                        }
                    @endphp
                    <section class="space-y-4" x-data="{ collapsed: false }">
                        <button type="button" @click="collapsed = !collapsed"
                                class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-sm hover:border-pink-300 dark:hover:border-pink-700 transition-all text-left">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0"
                                      style="background-color: {{ $grpColor }}20;">
                                    {{ $grpIcon }}
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-black text-gray-900 dark:text-white truncate heading-font">{{ $grpTitle }}</h2>
                                    @if($grpSub)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $grpSub }}</p>
                                    @endif
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 shrink-0">
                                    {{ $items->count() }}
                                </span>
                            </div>
                            <svg class="w-4 h-4 text-gray-400 transition-transform shrink-0" :class="collapsed ? '-rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="!collapsed"
                             :class="mapMode === 'hidden' ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3' : (mapMode === 'expanded' ? 'grid-cols-1 xl:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 2xl:grid-cols-3')"
                             class="grid gap-5">
                            @foreach($items as $m)
                                @include('microsites.public.partials.directory-card', ['m' => $m])
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @else
                <div :class="mapMode === 'hidden' ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3' : (mapMode === 'expanded' ? 'grid-cols-1 xl:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 2xl:grid-cols-3')"
                     class="grid gap-5">
                    @foreach($microsites as $m)
                        @include('microsites.public.partials.directory-card', ['m' => $m])
                    @endforeach
                </div>
            @endif

            @if($microsites->hasPages())
                <div class="pt-4 border-t border-gray-200 dark:border-gray-800">
                    {{ $microsites->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- PANEL DE MAPA COMPACTO (25% por defecto, expandible u ocultable) --}}
    <aside :class="[
                viewMode === 'map' ? 'flex' : (mapMode === 'hidden' ? 'hidden' : 'hidden lg:flex'),
                mapMode === 'expanded' ? 'lg:col-span-5' : 'lg:col-span-3'
           ]"
           class="relative h-full w-full flex-col bg-white dark:bg-gray-900 border-l border-gray-200 dark:border-gray-800 shadow-lg z-10 transition-all duration-200">

        {{-- Barra superior compacta del mapa --}}
        <div class="shrink-0 px-3.5 py-2.5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2 bg-gray-50/80 dark:bg-gray-900">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2.5 h-2.5 rounded-full bg-pink-500 shrink-0"></span>
                <span class="text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-200 truncate">
                    Mapa ({{ $mapMicrosites->count() }})
                </span>
            </div>
            <div class="hidden lg:flex items-center gap-1">
                <button type="button"
                        @click="mapMode = (mapMode === 'expanded' ? 'compact' : 'expanded')"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-pink-600 hover:bg-pink-50 dark:hover:bg-gray-800 transition-colors"
                        :title="mapMode === 'expanded' ? 'Hacer mapa compacto' : 'Ampliar mapa'">
                    <svg x-show="mapMode !== 'expanded'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <svg x-show="mapMode === 'expanded'" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
                <button type="button"
                        @click="mapMode = 'hidden'"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                        title="Ocultar mapa">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="flex-1 relative min-h-0">
            <div id="map" class="w-full h-full"></div>
        </div>
    </aside>

    <!-- Botón flotante para alternar vista en móvil -->
    <div class="lg:hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-[2000]">
        <button @click="viewMode = (viewMode === 'list' ? 'map' : 'list')"
                class="flex items-center gap-2 px-5 py-3 bg-pink-600 dark:bg-pink-500 hover:bg-pink-500 dark:hover:bg-pink-400 text-white text-xs font-black uppercase tracking-wider rounded-full shadow-2xl shadow-pink-500/30 transition-all active:scale-95 select-none">
            <span x-show="viewMode === 'list'" class="flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                {{ __('View Map') }}
            </span>
            <span x-show="viewMode === 'map'" class="flex items-center gap-2" x-cloak>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                {{ __('View List') }}
            </span>
        </button>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const defaultLat = 40.416775;
        const defaultLng = -3.703790;

        const map = L.map('map', {
            zoomControl: false
        }).setView([defaultLat, defaultLng], 6);

        L.control.zoom({ position: 'topright' }).addTo(map);

        const isDark = document.documentElement.classList.contains('dark');
        const cartoUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';

        L.tileLayer(cartoUrl, {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 20
        }).addTo(map);

        const pinIcon = L.divIcon({
            html: `
                <div class="relative w-8 h-8 flex items-center justify-center">
                    <span class="absolute w-6 h-6 bg-pink-500/35 rounded-full animate-ping opacity-75"></span>
                    <div class="w-7.5 h-7.5 bg-gradient-to-tr from-pink-500 to-rose-600 rounded-full border-2 border-white dark:border-gray-950 flex items-center justify-center text-white shadow-md">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                    </div>
                </div>`,
            className: 'custom-pin',
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -32]
        });

        const mapMicrosites = @json($mapMicrosites);
        if (isDark) {
            const layer = document.querySelector('.leaflet-layer');
            if (layer) layer.style.filter = 'invert(100%) hue-rotate(180deg) brightness(95%) contrast(90%)';
        }
        const markersGroup = L.featureGroup();
        const markersMap = new Map();

        mapMicrosites.forEach(m => {
            if (m.latitude && m.longitude) {
                const marker = L.marker([parseFloat(m.latitude), parseFloat(m.longitude)], { icon: pinIcon });
                const folderBadge = m.folder
                    ? `<span style="display:inline-block;margin-bottom:4px;padding:1px 6px;border-radius:6px;font-size:10px;font-weight:700;background:${m.folder.color}20;color:${m.folder.color};">${m.folder.icon || '📁'} ${m.folder.name}</span>`
                    : '';

                const popupContent = `
                    <div class="p-3 text-gray-900 dark:text-white font-sans max-w-xs">
                        ${folderBadge}
                        <h4 class="font-black text-sm heading-font line-clamp-2">${m.title}</h4>
                        <p class="text-[10px] font-bold text-pink-600 dark:text-pink-400 uppercase mt-0.5 tracking-wider">${m.team ? m.team.name : ''}</p>
                        ${m.city ? `<p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5 font-medium">${m.city}</p>` : ''}
                        <a href="/p/${m.slug}" target="_blank" class="block text-center mt-3 px-4 py-2 bg-pink-600 hover:bg-pink-500 text-white !text-white text-[10px] font-black uppercase tracking-widest rounded-lg shadow-sm transition-all select-none">
                            {{ __('View Microsite') }}
                        </a>
                    </div>
                `;

                marker.bindPopup(popupContent);
                markersMap.set(m.slug, marker);
                marker.addTo(markersGroup);
            }
        });

        markersGroup.addTo(map);

        if (mapMicrosites.length > 0 && markersGroup.getBounds().isValid()) {
            map.fitBounds(markersGroup.getBounds(), { padding: [35, 35], maxZoom: 13 });
        }

        const locateButtons = document.querySelectorAll('.locate-map-btn');
        locateButtons.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                const lat = parseFloat(this.getAttribute('data-lat'));
                const lng = parseFloat(this.getAttribute('data-lng'));
                const slug = this.getAttribute('data-slug');

                window.dispatchEvent(new CustomEvent('show-map'));

                if (!isNaN(lat) && !isNaN(lng)) {
                    setTimeout(() => {
                        map.invalidateSize();
                        map.setView([lat, lng], 14, { animate: true, duration: 0.8 });

                        const marker = markersMap.get(slug);
                        if (marker && markersGroup.hasLayer(marker)) {
                            marker.openPopup();
                        }
                    }, 180);
                }
            });
        });

        window.addEventListener('update-map-size', () => {
            if (map) {
                map.invalidateSize();
            }
        });

        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.attributeName === "class") {
                    const isDark = document.documentElement.classList.contains('dark');
                    const layer = document.querySelector('.leaflet-layer');
                    if (layer) {
                        layer.style.filter = isDark
                            ? 'invert(100%) hue-rotate(180deg) brightness(95%) contrast(90%)'
                            : 'none';
                    }
                }
            });
        });

        observer.observe(document.documentElement, { attributes: true });
    });
</script>
@endsection
