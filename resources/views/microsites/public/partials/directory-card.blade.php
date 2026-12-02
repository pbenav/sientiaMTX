@php
    $qrUrl = route('public.microsites.show', $m->slug);
    $qrCodeSvgModal = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(320)->margin(1)->color(219, 39, 119)->generate($qrUrl);
    $qrCodeSvgCard  = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(116)->margin(1)->color(17, 24, 39)->generate($qrUrl);
@endphp

<article onclick="if(!event.target.closest('a') && !event.target.closest('button')) window.open('{{ $qrUrl }}', '_blank')"
         class="microsite-item group bg-white dark:bg-gray-900 border border-gray-200/90 dark:border-gray-800 hover:border-pink-400 dark:hover:border-pink-600 rounded-2xl p-5 shadow-sm hover:shadow-xl hover:shadow-pink-500/10 transition-all duration-200 cursor-pointer flex flex-col justify-between gap-4">

    {{-- Contenido principal + QR grande --}}
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1 flex flex-col gap-2">
            {{-- Badges de Carpeta Temática y Equipo --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @if($m->folder)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[11px] font-bold border"
                          style="background-color: {{ $m->folder->color }}18; border-color: {{ $m->folder->color }}40; color: {{ $m->folder->color }};">
                        <span>{{ $m->folder->icon ?: '📁' }}</span>
                        <span class="truncate max-w-[140px]">{{ $m->folder->name }}</span>
                    </span>
                @endif
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-pink-50 dark:bg-pink-950/40 text-pink-600 dark:text-pink-400 border border-pink-100 dark:border-pink-900/40 truncate max-w-[160px]">
                    {{ $m->team->name }}
                </span>
            </div>

            {{-- Título --}}
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white leading-snug line-clamp-2 group-hover:text-pink-600 dark:group-hover:text-pink-400 transition-colors heading-font">
                <a href="{{ $qrUrl }}" target="_blank" class="hover:underline">{{ $m->title }}</a>
            </h3>

            {{-- Ruta amigable --}}
            <p class="text-[11px] font-mono text-gray-400 dark:text-gray-500 truncate">
                /p/{{ $m->slug }}
            </p>

            {{-- Ubicación, autor y visitas --}}
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400 pt-1">
                @if($m->city)
                    <span class="inline-flex items-center gap-1 font-medium">
                        <svg class="w-3.5 h-3.5 text-pink-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="truncate max-w-[140px]">{{ $m->city }}</span>
                    </span>
                @endif
                @if($m->user)
                    <span class="inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span class="truncate max-w-[130px]">{{ $m->user->name }}</span>
                    </span>
                @endif
                <span class="inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    {{ number_format($m->views) }}
                </span>
            </div>
        </div>

        {{-- Código QR grande, nítido y escaneable directamente --}}
        <button type="button"
                onclick="event.stopPropagation(); openQrModal('{{ base64_encode($qrCodeSvgModal) }}', 'qr-micrositio-{{ $m->slug }}.svg')"
                class="shrink-0 flex flex-col items-center gap-1 p-2.5 bg-white border-2 border-gray-100 hover:border-pink-400 rounded-2xl shadow-sm hover:shadow-md transition-all group/qr"
                title="Haz clic para ampliar o descargar el código QR">
            <div class="w-[116px] h-[116px] flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                {!! preg_replace('/<\?xml.*?\?>\n?/', '', $qrCodeSvgCard) !!}
            </div>
            <span class="text-[9px] font-black uppercase tracking-widest text-gray-400 group-hover/qr:text-pink-600 transition-colors">
                Ampliar QR
            </span>
        </button>
    </div>

    {{-- Pie con acciones --}}
    <div class="flex items-center justify-between gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
        <a href="{{ $qrUrl }}" target="_blank"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-pink-600 hover:bg-pink-500 text-white text-xs font-black tracking-wide shadow-sm shadow-pink-500/20 transition-all active:scale-95">
            <span>Abrir micrositio</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
            </svg>
        </a>

        <div class="flex items-center gap-1.5">
            @if($m->latitude && $m->longitude)
                <button type="button"
                        class="locate-map-btn inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-pink-50 dark:hover:bg-pink-950/40 text-gray-600 dark:text-gray-300 hover:text-pink-600 dark:hover:text-pink-400 text-xs font-bold transition-colors"
                        title="{{ __('View on map') }}"
                        data-lat="{{ $m->latitude }}"
                        data-lng="{{ $m->longitude }}"
                        data-slug="{{ $m->slug }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                    </svg>
                    <span>Mapa</span>
                </button>
            @endif
        </div>
    </div>
</article>
