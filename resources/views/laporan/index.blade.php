@extends('layouts.app')
@section('title', 'Laporan')

@php
    $judulJenis = ['bulanan' => 'Bulanan', 'triwulan' => 'Triwulan (3 Bulan)', 'tahunan' => 'Tahunan'];
    $judulPeriode = $jenis === 'tahunan' ? 'Tahun ' . $tahun : ($jenis === 'triwulan' ? 'Triwulan ' . $triwulan . ' · ' . $tahun : tanggal($mulai, 'F Y'));
@endphp

@push('styles')
<style>@media print { aside, header, nav, .no-print { display: none !important } body, main { background: #fff !important; margin: 0 !important; padding: 0 !important } .card { box-shadow: none !important; break-inside: avoid } }</style>
@endpush

@section('content')
<x-page-header title="Laporan" subtitle="Ringkasan keuangan dan penjualan berdasarkan periode." :breadcrumbs="['Laporan' => null]">
    <x-slot:actions><button type="button" class="btn btn-secondary no-print" onclick="window.print()"><x-icon name="printer" class="size-4"/> Cetak / Simpan PDF</button></x-slot:actions>
</x-page-header>

<div class="card no-print mb-5 p-4" x-data>
    <form method="GET" action="{{ route('laporan.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <x-field label="Jenis Laporan" name="jenis">
            <x-select name="jenis" :options="$judulJenis" :value="$jenis" x-on:change="$el.closest('form').submit()"/>
        </x-field>
        <x-field label="Tahun" name="tahun"><x-select name="tahun" :options="$tahunOpsi->mapWithKeys(fn ($y) => [$y => $y . ''])" :value="$tahun"/></x-field>
        @if ($jenis === 'bulanan')
            <x-field label="Bulan" name="bulan"><select name="bulan" class="form-input"><option value="1" @selected($bulan === 1)>Januari</option><option value="2" @selected($bulan === 2)>Februari</option><option value="3" @selected($bulan === 3)>Maret</option><option value="4" @selected($bulan === 4)>April</option><option value="5" @selected($bulan === 5)>Mei</option><option value="6" @selected($bulan === 6)>Juni</option><option value="7" @selected($bulan === 7)>Juli</option><option value="8" @selected($bulan === 8)>Agustus</option><option value="9" @selected($bulan === 9)>September</option><option value="10" @selected($bulan === 10)>Oktober</option><option value="11" @selected($bulan === 11)>November</option><option value="12" @selected($bulan === 12)>Desember</option></select></x-field>
        @elseif ($jenis === 'triwulan')
            <x-field label="Triwulan" name="triwulan"><select name="triwulan" class="form-input"><option value="1" @selected($triwulan === 1)>Triwulan 1 (Jan–Mar)</option><option value="2" @selected($triwulan === 2)>Triwulan 2 (Apr–Jun)</option><option value="3" @selected($triwulan === 3)>Triwulan 3 (Jul–Sep)</option><option value="4" @selected($triwulan === 4)>Triwulan 4 (Okt–Des)</option></select></x-field>
        @endif
        <button type="submit" class="btn btn-primary">Generate Laporan</button>
    </form>
</div>

<div class="mb-5 flex items-end justify-between gap-3">
    <div><p class="text-sm font-medium text-slate-500">{{ $judulJenis[$jenis] }}</p><h2 class="text-2xl font-semibold text-slate-900">{{ $judulPeriode }}</h2><p class="mt-1 text-xs text-slate-500">Periode {{ tanggal($mulai, 'j M Y') }} – {{ tanggal($akhir, 'j M Y') }}</p></div>
</div>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-stat-card label="Kas Masuk" :value="rupiah($kasMasuk)" tone="utama" icon="arrow-down-left"/>
    <x-stat-card label="Kas Keluar" :value="rupiah($kasKeluar)" icon="arrow-up-right"/>
    <x-stat-card label="Saldo Periode" :value="rupiah($kasMasuk - $kasKeluar)" :tone="$kasMasuk - $kasKeluar < 0 ? 'bahaya' : 'default'" icon="wallet"/>
    <x-stat-card label="Pembayaran" :value="$pembayaran->count() . ' transaksi'" icon="receipt"/>
</div>

<x-card title="Rincian Per Bulan" class="mb-5" :padding="false">
    <div class="table-wrap"><table class="table"><thead><tr><th>Periode</th><th class="text-right">Kas Masuk</th><th class="text-right">Kas Keluar</th><th class="text-right">Saldo</th><th class="text-right">Pembayaran</th><th class="text-right">Penjualan</th></tr></thead><tbody>
        @foreach ($rincian as $r)
            <tr><td class="font-medium">{{ $r['label'] }}</td><td class="text-right tabular-nums">{{ rupiah($r['masuk']) }}</td><td class="text-right tabular-nums">{{ rupiah($r['keluar']) }}</td><td class="text-right font-medium tabular-nums {{ $r['saldo'] < 0 ? 'text-red-600' : '' }}">{{ rupiah($r['saldo']) }}</td><td class="text-right tabular-nums">{{ $r['pembayaran'] }}</td><td class="text-right tabular-nums">{{ $r['penjualan'] }}</td></tr>
        @endforeach
    </tbody></table></div>
</x-card>

<div class="grid gap-5 xl:grid-cols-2">
    <x-card title="Pembayaran Masuk" :padding="false"><div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Sumber</th><th>Metode</th><th class="text-right">Nominal</th></tr></thead><tbody>
        @forelse ($pembayaran as $p)<tr><td>{{ tanggal($p->tanggal) }}</td><td>{{ $p->transaksi?->konsumen?->nama_lengkap ?? '—' }}<div class="text-xs text-slate-500">{{ $p->transaksi?->kavling?->kode_kavling ?? $p->kode }}</div></td><td>{{ $p->label_metode }}</td><td class="text-right tabular-nums">{{ rupiah($p->nominal) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400">Belum ada pembayaran pada periode ini.</td></tr>@endforelse
    </tbody></table></div></x-card>
    <x-card title="Penjualan" :padding="false"><div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Transaksi</th><th>Konsumen</th><th class="text-right">Nilai Jual</th></tr></thead><tbody>
        @forelse ($penjualan as $t)<tr><td>{{ tanggal($t->tanggal) }}</td><td><a class="tautan" href="{{ route('transaksi-penjualan.show', $t) }}">{{ $t->kode_transaksi }}</a><div class="text-xs text-slate-500">{{ $t->kavling?->kode_kavling }}</div></td><td>{{ $t->konsumen?->nama_lengkap }}</td><td class="text-right tabular-nums">{{ rupiah($t->nilai_jual) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400">Belum ada penjualan pada periode ini.</td></tr>@endforelse
    </tbody></table></div></x-card>
</div>
@endsection
