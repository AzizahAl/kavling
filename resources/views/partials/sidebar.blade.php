@php
    // Menu per peran. Item: [label, route, ikon, pola route aktif, parameter route].
    // Menu yang route-nya tidak ada otomatis disembunyikan.
    // Sub menu (opsional): [label, route, pola route aktif].
    $pengguna = auth()->user();
    $menu = $pengguna?->isAgen() ? [
        [null, [
            ['Kinerja Saya', 'agen.show', 'home', 'agen.show', $pengguna->agen_id],
        ]],
        ['Penjualan', [
            ['Transaksi Penjualan', 'transaksi-penjualan.index', 'cart', 'transaksi-penjualan.*'],
        ]],
        ['Marketing', [
            ['Lead Harian', 'lead.index', 'funnel', 'lead.index'],
            ['Rekap Lead', 'lead.rekap', 'chart', 'lead.rekap'],
        ]],
    ] : [
        [null, [
            ['Dashboard', 'dashboard', 'home', 'dashboard'],
        ]],
        ['Data Master', [
            ['Kavling', 'kavling.index', 'grid', 'kavling.*'],
            ['Skema Harga', 'skema-harga.index', 'tag', 'skema-harga.*'],
            ['Agen & Marketing', 'agen.index', 'users', ['agen.*', 'lead.*']],
        ]],
        ['Penjualan', [
            ['Transaksi Penjualan', 'transaksi-penjualan.index', 'cart', ['transaksi-penjualan.*', 'pembayaran.*', 'dokumen.*']],
            ['Data Konsumen', 'konsumen.index', 'user', 'konsumen.*'],
            ['Angsuran & Piutang', 'angsuran.index', 'calendar', 'angsuran.*'],
        ]],
        ['Keuangan', [
            ['Kas Proyek', 'kas-proyek.index', 'wallet', 'kas-proyek.*'],
            ['RAB & Realisasi', 'rab.index', 'clipboard', 'rab.*'],
            ['Alokasi Cashflow', 'cashflow.index', 'cashflow', 'cashflow.*'],
        ]],
        [null, [
            // Menu dengan sub menu: isi 'anak' di posisi ke-6
            ['Laporan', 'laporan.index', 'document', 'laporan.*', null, [
                ['Buat Laporan', 'laporan.index', 'laporan.index'],
                ['Arsip Laporan', 'laporan.arsip', 'laporan.arsip*'],
            ]],
        ]],
    ];
@endphp

{{-- Latar redup saat sidebar terbuka di layar kecil --}}
<div x-show="sidebar" x-cloak x-transition:enter="transition-opacity duration-200" x-transition:enter-start="opacity-0" x-transition:leave="transition-opacity duration-200" x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-40 bg-slate-900/45 backdrop-blur-[2px] lg:hidden" x-on:click="sidebar = false"></div>

<aside class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col bg-brand-800 text-white transition-transform duration-250 ease-[var(--ease-halus)] lg:inset-y-4 lg:w-64 lg:translate-x-0"
       :class="sidebar ? 'translate-x-0 shadow-popup' : '-translate-x-full lg:translate-x-0'" aria-label="Menu utama">
    <div class="flex h-14 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-4">
        <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-3">
            <img src="{{ asset('img/logo-tectona.png') }}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-lg object-cover ring-1 ring-white/20">
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-semibold">{{ $namaProyek ?? 'Tectona Residen' }}</span>
                <span class="block text-[11px] text-brand-200">Manajemen Proyek</span>
            </span>
        </a>
        <button type="button" class="rounded-lg p-2 text-brand-100 hover:bg-white/10 lg:hidden" x-on:click="sidebar = false" aria-label="Tutup menu">
            <x-icon name="x" class="size-5"/>
        </button>
    </div>

    <nav class="min-h-0 flex-1 overflow-y-auto px-2 py-1 text-xs">
        @foreach ($menu as [$grup, $items])
            @php $items = array_filter($items, fn ($i) => Route::has($i[1])); @endphp
            @continue(empty($items))
            @if ($grup)
                <p class="px-2 pt-2 pb-0.5 text-[9px] font-semibold tracking-wider text-brand-200/80 uppercase">{{ $grup }}</p>
            @endif
            <ul class="space-y-0.5">
                @foreach ($items as $item)
                    @php
                        [$label, $route, $icon, $pola] = $item;
                        $aktif = request()->routeIs(...(array) $pola);
                    @endphp
                    @if (! empty($item[5]))
                        <li x-data="{ buka: @js($aktif) }">
                            <button type="button" x-on:click="buka = ! buka" :aria-expanded="buka"
                                    @class([
                                        'flex h-8 w-full items-center gap-2 rounded-lg px-2 text-left transition-colors duration-150',
                                        'font-medium text-white' => $aktif,
                                        'text-brand-50/85 hover:bg-white/10 hover:text-white' => ! $aktif,
                                    ])>
                                <x-icon :name="$icon" @class(['size-4', 'opacity-80' => ! $aktif])/>
                                <span class="flex-1">{{ $label }}</span>
                                <span class="inline-flex transition-transform duration-150" :style="buka ? 'transform: rotate(90deg)' : ''">
                                    <x-icon name="chevron-right" class="size-3.5 opacity-80"/>
                                </span>
                            </button>
                            <ul x-show="buka" x-cloak class="mt-0.5 ml-4 space-y-0.5 border-l border-white/20 pl-2">
                                @foreach ($item[5] as [$subLabel, $subRoute, $subPola])
                                    @continue(! Route::has($subRoute))
                                    @php $subAktif = request()->routeIs($subPola); @endphp
                                    <li>
                                        <a href="{{ route($subRoute) }}" @if ($subAktif) aria-current="page" @endif
                                           @class([
                                               'flex h-8 items-center rounded-lg px-3 transition-colors duration-150',
                                               'bg-white/15 font-medium text-white' => $subAktif,
                                               'text-brand-50/85 hover:bg-white/10 hover:text-white' => ! $subAktif,
                                           ])>{{ $subLabel }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li>
                            <a href="{{ route($route, $item[4] ?? null) }}" @if ($aktif) aria-current="page" @endif
                               @class([
                                   'relative flex h-8 items-center gap-2 rounded-lg px-2 transition-colors duration-150',
                                   'bg-white/15 font-medium text-white before:absolute before:inset-y-2 before:-left-3 before:w-1 before:rounded-r-full before:bg-brand-200' => $aktif,
                                   'text-brand-50/85 hover:bg-white/10 hover:text-white' => ! $aktif,
                               ])>
                                <x-icon :name="$icon" @class(['size-4', 'opacity-80' => ! $aktif])/>
                                {{ $label }}
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endforeach
    </nav>

    @if ($pengguna)
        <form method="POST" action="{{ route('logout') }}" data-confirm="Anda perlu login lagi untuk masuk ke aplikasi." data-confirm-title="Keluar dari aplikasi?" data-confirm-ok="Ya, keluar" class="shrink-0 border-t border-white/10 p-1.5">
            @csrf
            <button type="submit" class="flex h-8 w-full items-center gap-2 rounded-lg px-2 text-xs text-brand-50/85 transition-colors hover:bg-white/10 hover:text-white">
                <x-icon name="logout" class="size-4 opacity-80"/> Keluar
            </button>
        </form>
    @endif
</aside>