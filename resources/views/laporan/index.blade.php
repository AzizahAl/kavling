@extends('layouts.app')
@section('title', 'Laporan')

@php
    $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
    $namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $judulPeriode = match ($jenis) {
        'tahunan' => 'Tahun ' . $tahun,
        'triwulan' => 'Triwulan ' . $romawi[(int) $triwulan] . ' ' . $tahun,
        default => $namaBulan[(int) $bulan] . ' ' . $tahun,
    };
    $periodeAktif = $jenis === 'triwulan'
        ? 'Triwulan ' . $romawi[(int) $triwulan] . ' — ' . tanggal($mulai, 'F') . '–' . tanggal($akhir, 'F Y')
        : $judulPeriode;

    $ikon = fn ($d) => '<svg class="lap-ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
    $iKalender = 'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4';
    $iJam = 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2';
    $iNaik = 'M3 17l6-6 4 4 8-8M15 7h6v6';
    $iBank = 'M3 10l9-6 9 6M5 10v8M10 10v8M14 10v8M19 10v8M3 21h18';
    $iPie = 'M12 3a9 9 0 1 0 9 9h-9z M15 3.500a9 9 0 0 1 5.500 5.500H15z';
    $iGrid = 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z';
    $iMedali = 'M12 3a6 6 0 1 0 0 12 6 6 0 0 0 0-12zM9 14l-1 7 4-2 4 2-1-7';
    $iKas = 'M4 6h16v13H4zM4 10h16M16 14h1';
    $iLaporan = 'M4 4h16v16H4zM8 16v-4M12 16V8M16 16v-6';

    $r = $l['ringkasan'];
    $ringkasan = [
        ['Total Kavling Terjual', angka($l['kavling']['terjual']) . ' Unit', 'Status saat ini', $iKalender, true],
        ['Nilai Transaksi Penjualan', rupiah($r['nilai_transaksi']), 'Periode: ' . $judulPeriode, $iJam, false],
        ['Total Pembayaran Diterima', rupiah($r['pembayaran']), 'Periode: ' . $judulPeriode, $iNaik, true],
        ['Posisi Piutang Akhir Periode', rupiah($r['piutang']), 'Per ' . tanggal($akhir, 'j M Y'), $iKalender, false],
    ];
    // Urutan tab = urutan bagian laporan
    $tab = [
        ['penjualan', 'Laporan Penjualan Kavling', $iNaik],
        ['kavling', 'Laporan Data Kavling', $iGrid],
        ['agen', 'Laporan Agen & Marketing', $iMedali],
        ['piutang', 'Laporan Angsuran & Piutang', $iBank],
        ['kas', 'Laporan Kas Proyek', $iKas],
        ['rab', 'Laporan RAB & Realisasi', $iLaporan],
        ['alokasi', 'Laporan Alokasi Cashflow', $iPie],
    ];
    $jual = $l['penjualan'];
    $unitKavling = $l['kavling'];
    $agenL = $l['agen'];
    $piutang = $l['piutang'];
    $kas = $l['kas'];
    $rab = $l['rab'];
    $alok = $l['alokasi'];
    $puncak = max(1, collect($jual['tren'])->max('nilai'));

    $pilTransaksi = ['lunas' => 'hijau', 'angsuran' => 'kuning', 'dp' => 'kuning', 'booking' => 'kuning', 'reservasi' => 'biru'];
    $labelTransaksi = ['lunas' => 'Selesai', 'angsuran' => 'Angsuran', 'dp' => 'DP', 'booking' => 'Booking', 'reservasi' => 'Reservasi'];
    $pilKavling = ['tersedia' => 'hijau', 'reservasi' => 'biru', 'booking' => 'kuning', 'dp' => 'kuning', 'lunas' => 'pudar', 'terjual' => 'pudar'];
    $pilPiutang = ['Lancar' => 'hijau', 'Jatuh Tempo' => 'kuning', 'Terlambat' => 'merah'];

    $persenDari = fn ($n, $total) => $total > 0 ? $n / $total * 100 : 0;
    $warnaAgen = ['#1f3328', '#00701c', '#c9a227'];
@endphp

@push('styles')
<style>
    .lap { color: #131b2e; }
    .lap-ikon { width: 14px; height: 14px; flex: none; }
    .lap-atas { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 16px; }
    .lap-atas h1 { font-size: 30px; font-weight: 700; line-height: 1.2; }
    .lap-atas p { max-width: 520px; margin-top: 4px; font-size: 14px; color: #5b6275; }
    .lap-lencana { display: inline-flex; align-items: center; gap: 8px; max-width: 280px; padding: 6px 14px; border-radius: 999px; background: #d5e8d8; color: #1f4d2c; font-size: 12px; font-weight: 600; }
    .lap-kotak { background: #fff; border: 1px solid #e0e4ee; border-radius: 8px; }
    .lap-filter { padding: 16px; margin-bottom: 16px; }
    .lap-label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; }
    .lap-segmen { display: grid; grid-template-columns: repeat(3, 1fr); padding: 3px; margin-bottom: 14px; border-radius: 999px; background: #eaedfb; }
    .lap-segmen label { cursor: pointer; text-align: center; padding: 7px 4px; border-radius: 999px; font-size: 13px; font-weight: 600; color: #4a5165; }
    .lap-segmen input { position: absolute; opacity: 0; pointer-events: none; }
    .lap-segmen label:has(input:checked) { background: #fff; color: #131b2e; box-shadow: 0 1px 3px rgb(0 0 0 / .08); }
    .lap-segmen label:has(input:focus-visible) { outline: 2px solid #1f3328; }
    .lap-pilih { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom: 14px; }
    .lap-pilih select { width: 100%; border: 1px solid #ccd2e0; border-radius: 999px; background-color: #f8f9ff; padding: 8px 36px 8px 14px; font-size: 13px; }
    .lap-bawah { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding-top: 12px; border-top: 1px solid #e0e4ee; }
    .lap-bawah small { display: block; font-size: 12px; color: #5b6275; }
    .lap-bawah strong { font-size: 16px; }
    .lap-tombol { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; padding: 9px 20px; border: 1px solid #1f3328; border-radius: 6px; background: #1f3328; color: #fff; font-size: 13px; font-weight: 600; }

    .lap-ringkasan { display: grid; gap: 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); margin-bottom: 16px; }
    .lap-ringkasan > div { display: flex; flex-direction: column; justify-content: space-between; gap: 10px; padding: 14px; }
    .lap-ringkasan h3 { font-size: 12px; font-weight: 600; color: #4a5165; max-width: 130px; }
    .lap-ringkasan b { font-size: clamp(16px, 4.5vw, 24px); line-height: 1.2; overflow-wrap: anywhere; }
    .lap-ringkasan span { display: flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 600; color: #4a5165; }
    .lap-ringkasan span.hijau { color: #00701c; }
    @media (min-width: 1024px) { .lap-ringkasan { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

    .lap-tab { display: flex; flex-wrap: nowrap; gap: 22px; overflow-x: auto; overflow-y: hidden; min-width: 0; max-width: 100%; contain: inline-size; scrollbar-width: thin; padding: 0 14px; border-bottom: 0; border-radius: 8px 8px 0 0; }
    .lap-tab a { position: relative; flex: 0 0 auto; display: flex; align-items: center; gap: 6px; padding: 12px 0 10px; border-bottom: 2px solid transparent; white-space: nowrap; font-size: 13px; font-weight: 600; color: #4a5165; }
    .lap-tab a { transition: color .2s, transform .15s; }
    .lap-tab a:hover { color: #131b2e; }
    .lap-tab a:active { transform: scale(.95); }
    .lap-tab a::after { content: ''; position: absolute; left: 0; right: 0; bottom: -2px; height: 2px; background: #131b2e; transform: scaleX(0); transition: transform .3s ease; }
    .lap-tab a.aktif { color: #131b2e; }
    .lap-tab a.aktif::after { transform: scaleX(1); }
    .lap-isi { padding: 20px 16px; border-radius: 0 0 8px 8px; }
    .lap-bagian { margin-top: 24px; padding: 18px; scroll-margin-top: 80px; }
    .lap-bagian.pertama { margin-top: 0; padding: 0; border: 0; }
    .lap-bagian h2 { font-size: 20px; font-weight: 700; }
    .lap-sub { font-size: 12px; color: #5b6275; padding-bottom: 14px; margin-bottom: 14px; border-bottom: 1px solid #e0e4ee; }
    .lap-angka { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); margin-bottom: 16px; }
    .lap-angka div { padding: 12px 14px; border: 1px solid #e0e4ee; border-radius: 6px; background: #f4f6fd; }
    .lap-angka small { display: block; margin-bottom: 4px; font-size: 11px; font-weight: 600; color: #4a5165; }
    .lap-angka b { font-size: 18px; }
    .lap .hijau-teks { color: #00701c; }
    .lap .merah-teks { color: #c0161c; }
    .lap .emas-teks { color: #86680a; }

    .lap-dua { display: grid; gap: 16px; margin-bottom: 16px; }
    @media (min-width: 1100px) { .lap-dua { grid-template-columns: minmax(0, 2.1fr) minmax(0, 1fr); } }
    .lap-panel { padding: 16px; }
    .lap-panel h3 { font-size: 16px; font-weight: 700; }
    .lap-panel > p { font-size: 12px; color: #5b6275; }
    .lap-grafik { display: flex; align-items: flex-end; gap: 6px; height: 170px; margin-top: 20px; }
    .lap-grafik div { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; font-size: 11px; color: #4a5165; }
    .lap-grafik i { display: block; width: 62%; min-width: 8px; margin-bottom: 6px; background: #3d4e43; border-radius: 3px 3px 0 0; }
    .lap-grafik div.sorot { font-weight: 700; color: #131b2e; }
    .lap-grafik div.sorot i { background: #c9a227; }
    .lap-rekap { margin-top: 16px; font-size: 12px; }
    .lap-rekap > div { display: flex; justify-content: space-between; gap: 8px; font-weight: 700; }
    .lap-titik { display: inline-block; width: 8px; height: 8px; margin-right: 6px; border-radius: 50%; }
    .lap-garis { height: 6px; border-radius: 999px; background: #e4e8f7; overflow: hidden; }
    .lap-garis i { display: block; height: 100%; border-radius: 999px; }
    .lap-rekap small { display: block; margin: 4px 0 14px; color: #4a5165; }

    .lap-gulir { overflow-x: auto; }
    .lap table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .lap th { padding: 9px 10px; background: #eef1fc; text-align: left; font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #4a5165; }
    .lap td { padding: 10px; border-bottom: 1px solid #e0e4ee; }
    .lap .kanan { text-align: right; white-space: nowrap; }
    .lap .tengah { text-align: center; }
    .lap td.tebal { font-weight: 600; }
    .lap-pil { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .lap-pil.hijau { background: #98f79a; color: #05521a; }
    .lap-pil.kuning { background: #ffe08a; color: #6d4f00; }
    .lap-pil.merah { background: #ffdad6; color: #a00f15; }
    .lap-pil.biru { background: #dce2f7; color: #26324f; }
    table .lap-kosong, .lap .lap-kosong { text-align: center; color: #8a90a0; }
    .lap-pil.pudar { background: #cfe5d3; color: #1f4d2c; }
    .lap-sebar { display: flex; height: 9px; margin: 6px 0 16px; border-radius: 999px; overflow: hidden; }
    .lap-banding { padding: 14px; margin-bottom: 16px; font-size: 12px; }
    .lap-banding h3 { font-weight: 700; margin-bottom: 8px; }
    .lap-banding > div { display: grid; grid-template-columns: 110px 1fr 70px; align-items: center; gap: 10px; padding: 4px 0; }
    .lap-banding b { text-align: right; }
    .lap-persen { display: flex; align-items: center; gap: 10px; }
    .lap-persen .lap-garis { width: 90px; }

    /* Animasi saat bagian laporan dibuka */
    @keyframes lap-naik { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: none; } }
    @keyframes lap-pudar { from { opacity: 0; } to { opacity: 1; } }
    @keyframes lap-tumbuh { from { transform: scaleY(0); } to { transform: scaleY(1); } }
    @keyframes lap-isi-garis { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    .lap-muncul > * { animation: lap-naik .55s ease both; animation-delay: .15s; }
    .lap-muncul > :nth-child(2) { animation-delay: .22s; }
    .lap-muncul > :nth-child(3) { animation-delay: .3s; }
    .lap-muncul > :nth-child(4) { animation-delay: .4s; }
    .lap-muncul > :nth-child(5) { animation-delay: .5s; }
    .lap-muncul > :nth-child(n+6) { animation-delay: .6s; }
    .lap-muncul .lap-grafik i { transform-origin: bottom; animation: lap-tumbuh .8s ease .5s both; }
    .lap-muncul .lap-garis i, .lap-muncul .lap-sebar i { transform-origin: left; animation: lap-isi-garis .8s ease .5s both; }
    .lap-muncul tbody tr { animation: lap-pudar .4s ease both; animation-delay: .75s; }
    .lap-muncul tbody tr:nth-child(1) { animation-delay: .45s; }
    .lap-muncul tbody tr:nth-child(2) { animation-delay: .51s; }
    .lap-muncul tbody tr:nth-child(3) { animation-delay: .57s; }
    .lap-muncul tbody tr:nth-child(4) { animation-delay: .63s; }
    .lap-muncul tbody tr:nth-child(5) { animation-delay: .69s; }
    @media (prefers-reduced-motion: reduce) { .lap * { animation: none !important; transition: none !important; } }

    @media print {
        .lap * { animation: none !important; }
        aside, header, nav, .no-print { display: none !important; }
        body, main { background: #fff !important; margin: 0 !important; padding: 0 !important; }
        .lap * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .lap-ringkasan > div, .lap-panel, .lap tr { break-inside: avoid; }
    }
</style>
@endpush

@section('content')
<div class="lap" x-data="{
    tab: 'penjualan',
    buka(id) {
        this.tab = id;
        const bagian = document.getElementById('lap-' + id);
        const diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        bagian.classList.remove('lap-muncul');
        void bagian.offsetWidth; // supaya animasi bisa diulang
        bagian.scrollIntoView({ behavior: diam ? 'auto' : 'smooth', block: 'start' });
        bagian.classList.add('lap-muncul');
    }
}">

    <div class="lap-atas">
        <div>
            <h1>Laporan</h1>
            <p>Pantau penjualan, pembayaran, keuangan, dan kinerja proyek kavling berdasarkan periode.</p>
        </div>
        <span class="lap-lencana">{!! $ikon($iKalender) !!} Periode Aktif: {{ $periodeAktif }}</span>
    </div>

    {{-- Filter periode --}}
    <form method="GET" action="{{ route('laporan.index') }}" class="lap-kotak lap-filter no-print">
        <span class="lap-label">Jenis Periode</span>
        <div class="lap-segmen">
            @foreach (['bulanan' => 'Bulanan', 'triwulan' => 'Triwulan', 'tahunan' => 'Tahunan'] as $nilai => $teks)
                <label><input type="radio" name="jenis" value="{{ $nilai }}" @checked($jenis === $nilai) onchange="this.form.submit()">{{ $teks }}</label>
            @endforeach
        </div>
        <div class="lap-pilih">
            @if ($jenis === 'triwulan')
                <label><span class="lap-label">Pilih Triwulan</span>
                    <select name="triwulan" onchange="this.form.submit()">
                        @foreach ([1 => 'Januari–Maret', 'April–Juni', 'Juli–September', 'Oktober–Desember'] as $n => $rentang)
                            <option value="{{ $n }}" @selected((int) $triwulan === $n)>Triwulan {{ $romawi[$n] }} ({{ $rentang }})</option>
                        @endforeach
                    </select>
                </label>
            @elseif ($jenis === 'bulanan')
                <label><span class="lap-label">Pilih Bulan</span>
                    <select name="bulan" onchange="this.form.submit()">
                        @foreach ($namaBulan as $n => $nama)
                            <option value="{{ $n }}" @selected((int) $bulan === $n)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label><span class="lap-label">Tahun</span>
                <select name="tahun" onchange="this.form.submit()">
                    @foreach ($tahunOpsi as $y)
                        <option value="{{ $y }}" @selected((int) $tahun === (int) $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="lap-bawah">
            <div><small>Periode laporan yang dipilih</small><strong>{{ $judulPeriode }}</strong></div>
            <button type="submit" form="lap-arsip" class="lap-tombol">{!! $ikon($iLaporan) !!} Buat Laporan</button>
        </div>
    </form>

    {{-- Tombol Buat Laporan: simpan periode yang tampil ke Arsip, lalu unduh PDF-nya --}}
    <form method="POST" action="{{ route('laporan.generate') }}" id="lap-arsip"
          data-confirm="Laporan {{ $judulPeriode }} akan disimpan ke Arsip Laporan dan PDF-nya diunduh."
          data-confirm-title="Buat laporan?" data-confirm-ok="Buat Laporan">
        @csrf
        <input type="hidden" name="jenis" value="{{ $jenis }}">
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <input type="hidden" name="triwulan" value="{{ $triwulan }}">
    </form>

    <div class="lap-ringkasan">
        @foreach ($ringkasan as [$judul, $nilai, $ket, $d, $hijau])
            <div class="lap-kotak">
                <h3>{{ $judul }}</h3>
                <b>{{ $nilai }}</b>
                <span @class(['hijau' => $hijau])>{!! $ikon($d) !!} {{ $ket }}</span>
            </div>
        @endforeach
    </div>

    <div class="lap-kotak lap-tab no-print">
        @foreach ($tab as [$id, $teks, $d])
            <a href="#lap-{{ $id }}" x-on:click.prevent="buka('{{ $id }}')" :class="tab === '{{ $id }}' && 'aktif'">{!! $ikon($d) !!} {{ $teks }}</a>
        @endforeach
    </div>

    <div class="lap-kotak lap-isi">
        {{-- 1. Penjualan --}}
        <section id="lap-penjualan" class="lap-bagian pertama lap-muncul">
            <h2>1. Laporan Penjualan Kavling</h2>
            <p class="lap-sub">Rekapitulasi transaksi penjualan unit kavling periode {{ $judulPeriode }}</p>
            <div class="lap-angka">
                <div><small>Jumlah Transaksi Berhasil</small><b>{{ angka($jual['jumlah']) }} Transaksi</b></div>
                <div><small>Total Nilai Penjualan</small><b class="hijau-teks">{{ rupiah($jual['total']) }}</b></div>
                <div><small>Rata-rata Nilai Transaksi</small><b>{{ rupiah($jual['rata']) }}</b></div>
            </div>
            <div class="lap-dua">
                <div class="lap-kotak lap-panel">
                    <h3>Grafik Tren Penjualan Bulanan</h3>
                    <p>Nilai transaksi per bulan ({{ $tahun }}). Arahkan kursor untuk jumlah unit.</p>
                    <div class="lap-grafik">
                        @foreach ($jual['tren'] as $b)
                            <div @class(['sorot' => $b['sorot']]) title="{{ $b['label'] }}: {{ $b['unit'] }} unit, {{ rupiah($b['nilai']) }}"><i style="height: {{ $b['nilai'] / $puncak * 82 }}%"></i>{{ $b['label'] }}</div>
                        @endforeach
                    </div>
                </div>
                <div class="lap-kotak lap-panel">
                    <h3>Rekap Status Transaksi</h3>
                    <p>Distribusi dari total {{ angka($jual['rekap_unit']) }} transaksi sampai akhir periode</p>
                    <div class="lap-rekap">
                        @foreach ($jual['rekap'] as $s)
                            <div><span><span class="lap-titik" style="background: {{ $s['warna'] }}"></span>{{ $s['label'] }}</span><span>{{ $s['unit'] }} Unit ({{ angka($s['persen'], 1) }}%)</span></div>
                            <div class="lap-garis" style="margin-top:6px"><i style="width: {{ $s['persen'] }}%; background: {{ $s['warna'] }}"></i></div>
                            <small>{{ rupiah($s['nilai']) }}</small>
                        @endforeach
                        <div style="border-top:1px solid #e0e4ee;padding-top:12px"><span>Rata-rata Nilai Kavling</span><span>{{ rupiah($jual['rata_kavling']) }}</span></div>
                    </div>
                </div>
            </div>
            <div class="lap-gulir">
                <table>
                    <thead><tr><th>Nomor</th><th>Nomor Transaksi</th><th>Tanggal Transaksi</th><th>Nama Konsumen</th><th>Nomor Kavling</th><th>Nama Agen</th><th class="kanan">Nilai Transaksi</th><th class="tengah">Status Transaksi</th></tr></thead>
                    <tbody>
                        @foreach ($jual['baris'] as $t)
                            <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $t['kode'] }}</td><td>{{ tanggal($t['tanggal']) }}</td><td class="tebal">{{ $t['konsumen'] ?? '—' }}</td><td>{{ $t['kavling'] ?? '—' }}</td><td>{{ $t['agen'] ?? '—' }}</td><td class="kanan tebal">{{ rupiah($t['nilai']) }}</td><td class="tengah"><span class="lap-pil {{ $pilTransaksi[$t['status']] ?? 'biru' }}">{{ $labelTransaksi[$t['status']] ?? $t['status'] }}</span></td></tr>
                        @endforeach
                        @if (empty($jual['baris'])) <tr><td colspan="8" class="lap-kosong">Belum ada data pada periode ini.</td></tr> @endif
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2. Data kavling --}}
        <section id="lap-kavling" class="lap-kotak lap-bagian">
            <h2>2. Laporan Data Kavling</h2>
            <p class="lap-sub">Status ketersediaan dan distribusi unit kavling (kondisi saat laporan dibuat)</p>
            <div class="lap-angka">
                <div><small>Total Kavling</small><b>{{ $unitKavling['total'] }}</b></div>
                <div><small>Tersedia</small><b class="hijau-teks">{{ $unitKavling['tersedia'] }}</b></div>
                <div><small>Reservasi / Booking</small><b class="emas-teks">{{ $unitKavling['booking'] }}</b></div>
                <div><small>DP</small><b>{{ $unitKavling['dp'] }}</b></div>
                <div><small>Terjual</small><b>{{ $unitKavling['terjual'] }}</b></div>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:600"><span>Distribusi Status Kavling ({{ $unitKavling['total'] }} Unit)</span><span>{{ angka($persenDari($unitKavling['terjual'], $unitKavling['total']), 1) }}% Terjual</span></div>
            <div class="lap-sebar" style="background:#e4e8f7">
                @foreach (['terjual' => '#1f3328', 'dp' => '#c9a227', 'booking' => '#e6c14c', 'tersedia' => '#79dd7c'] as $kunci => $warna)
                    <i style="width: {{ $persenDari($unitKavling[$kunci], $unitKavling['total']) }}%; background: {{ $warna }}"></i>
                @endforeach
            </div>
            <div class="lap-gulir">
                <table>
                    <thead><tr><th>Blok</th><th>Nomor Kavling</th><th>Tipe / Luas</th><th class="kanan">Harga</th><th class="tengah">Status</th></tr></thead>
                    <tbody>
                        @foreach ($unitKavling['baris'] as $k)
                            <tr><td class="tebal">Blok {{ $k['blok'] }}</td><td>{{ $k['kode'] }}</td><td>{{ $k['tipe'] }} · {{ $k['luas'] ? angka($k['luas']) . ' m²' : 'luas belum final' }}{{ $k['ukuran'] ? ' (' . $k['ukuran'] . ')' : '' }}</td><td class="kanan tebal">{{ $k['harga'] ? rupiah($k['harga']) : '—' }}</td><td class="tengah"><span class="lap-pil {{ $pilKavling[$k['status']] ?? 'biru' }}">{{ \App\Models\Kavling::LABEL_STATUS[$k['status']] ?? $k['status'] }}</span></td></tr>
                        @endforeach
                        @if (empty($unitKavling['baris'])) <tr><td colspan="5" class="lap-kosong">Belum ada data pada periode ini.</td></tr> @endif
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Agen --}}
        <section id="lap-agen" class="lap-kotak lap-bagian">
            <h2>3. Laporan Agen &amp; Marketing</h2>
            <p class="lap-sub">Evaluasi kinerja penjualan tim pemasaran periode {{ $judulPeriode }}</p>
            <div class="lap-angka">
                <div><small>Jumlah Agen Tercatat</small><b>{{ $agenL['jumlah_agen'] }} Agen</b></div>
                <div><small>Total Transaksi Berhasil</small><b>{{ $agenL['transaksi'] }} Transaksi</b></div>
                <div><small>Total Nilai Penjualan</small><b>{{ rupiah($agenL['nilai']) }}</b></div>
            </div>
            <div class="lap-kotak lap-banding">
                <h3>Perbandingan Kinerja Agen</h3>
                @foreach ($agenL['baris'] as $a)
                    <div><span>{{ $a['nama'] }}</span><span class="lap-garis"><i style="width: {{ $persenDari($a['nilai'], $agenL['maks']) }}%; background: {{ $warnaAgen[$loop->index % 3] }}"></i></span><b>{{ rupiah_singkat($a['nilai']) }}</b></div>
                @endforeach
                @if (empty($agenL['baris'])) <p class="lap-kosong">Belum ada penjualan pada periode ini.</p> @endif
            </div>
            <div class="lap-gulir">
                <table>
                    <thead><tr><th>Nomor</th><th>Nama Agen</th><th class="tengah">Jumlah Transaksi Berhasil</th><th class="tengah">Jumlah Kavling Terjual</th><th class="kanan">Total Nilai Penjualan</th></tr></thead>
                    <tbody>
                        @foreach ($agenL['baris'] as $a)
                            <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $a['nama'] }}</td><td class="tengah">{{ $a['jumlah'] }}</td><td class="tengah">{{ $a['unit'] }} Unit</td><td class="kanan tebal">{{ rupiah($a['nilai']) }}</td></tr>
                        @endforeach
                        @if (empty($agenL['baris'])) <tr><td colspan="5" class="lap-kosong">Belum ada data pada periode ini.</td></tr> @endif
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 4. Angsuran & piutang --}}
        <section id="lap-piutang" class="lap-kotak lap-bagian">
            <h2>4. Laporan Angsuran &amp; Piutang</h2>
            <p class="lap-sub">Pemantauan penerimaan angsuran dan sisa piutang konsumen per {{ tanggal($akhir, 'j M Y') }}</p>
            <div class="lap-angka">
                <div><small>Angsuran &amp; Pelunasan Diterima</small><b class="hijau-teks">{{ rupiah($piutang['angsuran']) }}</b></div>
                <div><small>Sisa Piutang Akhir</small><b class="emas-teks">{{ rupiah($piutang['sisa']) }}</b></div>
                <div><small>Tagihan Jatuh Tempo</small><b>{{ $piutang['jatuh_tempo'] }} Tagihan</b></div>
                <div><small>Tagihan Terlambat</small><b class="merah-teks">{{ $piutang['terlambat'] }} Tagihan</b></div>
            </div>
            <div class="lap-gulir">
                <table>
                    <thead><tr><th>Nomor</th><th>Nama Konsumen</th><th>Nomor Transaksi</th><th class="kanan">Total Kewajiban</th><th class="kanan">Pembayaran Diterima</th><th class="kanan">Sisa Piutang</th><th>Jatuh Tempo</th><th class="tengah">Status</th></tr></thead>
                    <tbody>
                        @foreach ($piutang['baris'] as $p)
                            <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $p['konsumen'] }}</td><td>{{ $p['kode'] }}</td><td class="kanan">{{ rupiah($p['kewajiban']) }}</td><td class="kanan tebal hijau-teks">{{ rupiah($p['diterima']) }}</td><td class="kanan tebal">{{ rupiah($p['sisa']) }}</td><td>{{ tanggal($p['jatuh_tempo']) }}</td><td class="tengah"><span class="lap-pil {{ $pilPiutang[$p['status']] }}">{{ $p['status'] }}</span></td></tr>
                        @endforeach
                        @if (empty($piutang['baris'])) <tr><td colspan="8" class="lap-kosong">Belum ada data pada periode ini.</td></tr> @endif
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 5. Kas proyek --}}
        <section id="lap-kas" class="lap-kotak lap-bagian">
            <h2>5. Laporan Kas Proyek</h2>
            <p class="lap-sub">Arus kas masuk dan keluar operasional proyek periode {{ $judulPeriode }}</p>
            <div class="lap-angka">
                <div><small>Total Pemasukan</small><b class="hijau-teks">{{ rupiah($kas['masuk']) }}</b></div>
                <div><small>Total Pengeluaran</small><b class="merah-teks">{{ rupiah($kas['keluar']) }}</b></div>
                <div><small>Saldo Kas Akhir Periode</small><b>{{ rupiah($kas['saldo']) }}</b></div>
            </div>
            <div class="lap-gulir">
                <table>
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Jenis Transaksi</th><th>Kategori</th><th>Keterangan</th><th class="kanan">Pemasukan</th><th class="kanan">Pengeluaran</th></tr></thead>
                    <tbody>
                        @foreach ($kas['baris'] as $k)
                            <tr><td>{{ $loop->iteration }}</td><td>{{ tanggal($k['tanggal']) }}</td><td>{{ $k['jenis'] === 'masuk' ? 'Kas Masuk' : 'Kas Keluar' }}</td><td>{{ $k['kategori'] }}</td><td>{{ $k['uraian'] }}</td><td class="kanan tebal hijau-teks">{{ $k['jenis'] === 'masuk' ? rupiah($k['nominal']) : '-' }}</td><td class="kanan tebal merah-teks">{{ $k['jenis'] === 'keluar' ? rupiah($k['nominal']) : '-' }}</td></tr>
                        @endforeach
                        @if (empty($kas['baris'])) <tr><td colspan="7" class="lap-kosong">Belum ada data pada periode ini.</td></tr> @endif
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 6. RAB --}}
        <section id="lap-rab" class="lap-kotak lap-bagian">
            <h2>6. Laporan RAB &amp; Realisasi</h2>
            <p class="lap-sub">Perbandingan rencana anggaran biaya terhadap realisasi pengeluaran</p>
            <div class="lap-angka">
                <div><small>Total Anggaran RAB</small><b>{{ rupiah($rab['anggaran']) }}</b></div>
                <div><small>Total Realisasi</small><b>{{ rupiah($rab['realisasi']) }}</b></div>
                <div><small>Sisa Anggaran</small><b class="{{ $rab['sisa'] < 0 ? 'merah-teks' : 'hijau-teks' }}">{{ rupiah($rab['sisa']) }}</b></div>
                <div><small>Persentase Penyerapan</small><b>{{ angka($rab['persen'], 1) }}%</b></div>
            </div>
            <div class="lap-gulir">
                <table>
                    <thead><tr><th>Nomor</th><th>Kategori Anggaran</th><th class="kanan">Anggaran RAB</th><th class="kanan">Realisasi</th><th class="kanan">Selisih Anggaran</th><th>Persentase Realisasi</th></tr></thead>
                    <tbody>
                        @foreach ($rab['baris'] as $b)
                            <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $b['kategori'] }}</td><td class="kanan">{{ rupiah($b['anggaran']) }}</td><td class="kanan">{{ rupiah($b['realisasi']) }}</td><td class="kanan {{ $b['selisih'] < 0 ? 'merah-teks' : 'hijau-teks' }}">{{ rupiah($b['selisih']) }}</td><td><span class="lap-persen"><span class="lap-garis"><i style="width: {{ min(100, $b['persen']) }}%; background:#00701c"></i></span><b>{{ angka($b['persen'], 1) }}%</b></span></td></tr>
                        @endforeach
                        @if (empty($rab['baris'])) <tr><td colspan="6" class="lap-kosong">Belum ada data pada periode ini.</td></tr> @endif
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 7. Alokasi cashflow --}}
        <section id="lap-alokasi" class="lap-kotak lap-bagian">
            <h2>7. Laporan Alokasi Cashflow</h2>
            <p class="lap-sub">Realisasi distribusi dana masuk berdasarkan pos alokasi proyek</p>
            <div class="lap-angka">
                <div><small>Total Rencana Alokasi</small><b>{{ rupiah($alok['rencana']) }}</b></div>
                <div><small>Total Realisasi Alokasi</small><b>{{ rupiah($alok['realisasi']) }}</b></div>
                <div><small>Selisih</small><b class="emas-teks">{{ rupiah($alok['selisih']) }}</b></div>
                <div><small>Persentase Realisasi</small><b class="hijau-teks">{{ angka($alok['persen'], 1) }}%</b></div>
            </div>
            <div class="lap-gulir">
                <table>
                    <thead><tr><th>Nomor</th><th>Kategori / Tujuan Alokasi</th><th class="kanan">Nilai Rencana</th><th class="kanan">Nilai Realisasi</th><th class="kanan">Selisih</th><th class="kanan">Persentase Realisasi</th></tr></thead>
                    <tbody>
                        @foreach ($alok['baris'] as $b)
                            <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $b['label'] }}</td><td class="kanan">{{ rupiah($b['rencana']) }}</td><td class="kanan">{{ rupiah($b['realisasi']) }}</td><td class="kanan">{{ rupiah($b['selisih']) }}</td><td class="kanan tebal hijau-teks">{{ angka($b['persen'], 1) }}%</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection