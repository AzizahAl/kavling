@php
    $l = $laporan->data['detail'];
    $mulai = $laporan->mulai;
    $akhir = $laporan->akhir;
    $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
    $rentang = tanggal($mulai, 'F') . '–' . tanggal($akhir, 'F Y');
    $judulPeriode = match ($laporan->jenis) {
        'tahunan'  => 'Tahun ' . $laporan->tahun . ' • ' . $rentang,
        'triwulan' => 'Triwulan ' . $romawi[(int) $laporan->triwulan] . ' • ' . $rentang,
        default    => tanggal($mulai, 'F Y'),
    };
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . angka(abs($n));
    $pct = fn ($n) => str_replace(',0', '', angka($n, 1)) . '%';
    $bagi = fn ($n, $total) => $total > 0 ? round($n / $total * 100, 2) : 0;

    $r = $l['ringkasan']; $jual = $l['penjualan']; $kav = $l['kavling']; $agen = $l['agen'];
    $piutang = $l['piutang']; $kas = $l['kas']; $rab = $l['rab']; $alok = $l['alokasi'];

    $labelTransaksi = ['lunas' => 'Selesai', 'angsuran' => 'Angsuran', 'dp' => 'DP', 'booking' => 'Booking', 'reservasi' => 'Reservasi'];
    $sebaran = [
        ['Terjual', $kav['terjual'], '#1f3328'], ['DP / Cicilan', $kav['dp'], '#c9a227'],
        ['Reservasi / Booking', $kav['booking'], '#e6c14c'], ['Tersedia', $kav['tersedia'], '#79dd7c'],
    ];
    $puncak = max(1, collect($jual['tren'])->max('nilai'));
    $warnaAgen = ['#1f3328', '#00701c', '#c9a227'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $judulPeriode }}</title>
    <style>
        @page { margin: 48px 44px 56px; }
        body { font-family: 'Times-Roman', serif; font-size: 10.5px; line-height: 1.35; color: #000; }
        .kaki { position: fixed; bottom: -34px; left: 0; right: 0; text-align: center; font-family: Helvetica, sans-serif; font-size: 8px; color: #777; }
        h1 { margin: 0 0 8px; text-align: center; font-size: 18px; }
        .periode { text-align: center; font-weight: bold; font-size: 12px; padding-bottom: 5px; border-bottom: 1px solid #000; }
        .dibuat { margin: 10px 0 16px; color: #666; }
        h2 { margin: 20px 0 8px; font-size: 12.5px; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .data th, .data td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
        .data th { background: #c2d69b; text-align: center; }
        .kanan { text-align: right; white-space: nowrap; }
        .grafik { margin: 8px 0 12px; page-break-inside: avoid; font-family: Helvetica, sans-serif; font-size: 8.5px; }
        .grafik .judul { font-weight: bold; font-size: 10.5px; margin-bottom: 6px; }
        .grafik table { margin: 0; }
        .grafik td { padding: 2px 3px; }
        .gambar { text-align: center; font-family: 'Times-Roman', serif; font-size: 9px; margin-top: 5px; }
        .jalur { height: 9px; background: #e4e8f7; }
        .isi { height: 9px; }
        .batang { width: 24px; margin: 0 auto; }
        .kotak { display: inline-block; width: 7px; height: 7px; margin-right: 3px; }
    </style>
</head>
<body>
    <div class="kaki">Laporan internal • Tectona Residen</div>

    <h1>LAPORAN PROYEK TECTONA RESIDEN</h1>
    <div class="periode">Periode: {{ $judulPeriode }}</div>
    <div class="dibuat">Tanggal dibuat: {{ tanggal($laporan->created_at ?? now(), 'j F Y H:i') }}</div>

    <h2>Ringkasan Eksekutif</h2>
    <table class="data">
        <thead><tr><th>Indikator</th><th>Hasil Periode</th><th>Keterangan</th></tr></thead>
        <tbody>
            <tr><td>Transaksi penjualan berhasil</td><td>{{ angka($jual['jumlah']) }} transaksi</td><td>Selama periode</td></tr>
            <tr><td>Kavling terjual</td><td>{{ angka($kav['terjual']) }} unit</td><td>Status saat laporan dibuat</td></tr>
            <tr><td>Nilai transaksi penjualan</td><td>{{ $rp($r['nilai_transaksi']) }}</td><td>Nilai transaksi berhasil</td></tr>
            <tr><td>Pembayaran diterima</td><td>{{ $rp($r['pembayaran']) }}</td><td>Selama periode</td></tr>
            <tr><td>Sisa piutang</td><td>{{ $rp($r['piutang']) }}</td><td>Posisi akhir periode</td></tr>
            <tr><td>Saldo kas proyek</td><td>{{ $rp($kas['saldo']) }}</td><td>Posisi akhir periode</td></tr>
        </tbody>
    </table>
    <p>Ringkasan ini menyajikan gambaran umum aktivitas penjualan, pembayaran, piutang, dan kas proyek selama periode laporan. Seluruh nilai dihitung dari data transaksi di sistem.</p>

    {{-- 1. Penjualan --}}
    <h2>1. Laporan Penjualan Kavling</h2>
    <table class="data">
        <thead><tr><th>Indikator</th><th>Hasil</th></tr></thead>
        <tbody>
            <tr><td>Jumlah transaksi berhasil</td><td>{{ angka($jual['jumlah']) }} transaksi</td></tr>
            <tr><td>Total nilai penjualan</td><td>{{ $rp($jual['total']) }}</td></tr>
            <tr><td>Rata-rata nilai transaksi</td><td>{{ $rp($jual['rata']) }}</td></tr>
        </tbody>
    </table>

    <div class="grafik">
        <div class="judul">Grafik Tren Penjualan Bulanan {{ $laporan->tahun }}</div>
        <table>
            <tr>
                @foreach ($jual['tren'] as $b)
                    <td style="width: 8.33%; height: 104px; vertical-align: bottom; text-align: center; border-bottom: 1px solid #aaa">
                        {{ $b['unit'] }} unit
                        @if ($b['nilai'] > 0)<div class="batang" style="height: {{ round($b['nilai'] / $puncak * 86) }}px; background: {{ $b['sorot'] ? '#c9a227' : '#3d4e43' }}"></div>@endif
                    </td>
                @endforeach
            </tr>
            <tr>@foreach ($jual['tren'] as $b)<td style="text-align: center">{{ $b['label'] }}</td>@endforeach</tr>
        </table>
        <div class="gambar">Gambar 1. Tren nilai penjualan per bulan beserta jumlah unitnya.</div>
    </div>

    <div class="grafik">
        <div class="judul">Rekap Status Transaksi ({{ angka($jual['rekap_unit']) }} transaksi sampai akhir periode)</div>
        <table>
            @foreach ($jual['rekap'] as $s)
                <tr>
                    <td style="width: 20%">{{ $s['label'] }}</td>
                    <td style="width: 45%"><div class="jalur"><div class="isi" style="width: {{ $s['persen'] }}%; background: {{ $s['warna'] }}"></div></div></td>
                    <td class="kanan">{{ $s['unit'] }} unit ({{ $pct($s['persen']) }}) • {{ $rp($s['nilai']) }}</td>
                </tr>
            @endforeach
        </table>
        <div class="gambar">Gambar 2. Rekap status transaksi.</div>
    </div>

    <table class="data">
        <thead><tr><th>No</th><th>Nomor Transaksi</th><th>Tanggal Transaksi</th><th>Nama Konsumen</th><th>Nomor Kavling</th><th>Nama Agen</th><th>Nilai Transaksi</th><th>Status Transaksi</th></tr></thead>
        <tbody>
            @forelse ($jual['baris'] as $t)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $t['kode'] }}</td><td>{{ tanggal($t['tanggal']) }}</td><td>{{ $t['konsumen'] ?? '—' }}</td><td>{{ $t['kavling'] ?? '—' }}</td><td>{{ $t['agen'] ?? '—' }}</td><td class="kanan">{{ $rp($t['nilai']) }}</td><td>{{ $labelTransaksi[$t['status']] ?? $t['status'] }}</td></tr>
            @empty
                <tr><td colspan="8">Belum ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 2. Data kavling --}}
    <h2>2. Laporan Data Kavling</h2>
    <table class="data">
        <thead><tr><th>Total Kavling</th><th>Tersedia</th><th>Reservasi/Booking</th><th>DP/Cicilan</th><th>Terjual</th></tr></thead>
        <tbody><tr><td>{{ $kav['total'] }}</td><td>{{ $kav['tersedia'] }}</td><td>{{ $kav['booking'] }}</td><td>{{ $kav['dp'] }}</td><td>{{ $kav['terjual'] }}</td></tr></tbody>
    </table>

    <div class="grafik">
        <div class="judul">Distribusi Status Kavling ({{ $kav['total'] }} unit)</div>
        <table>
            <tr>
                @foreach ($sebaran as [$nama, $jumlah, $warna])
                    @if ($jumlah > 0)<td style="width: {{ $bagi($jumlah, $kav['total']) }}%; height: 11px; padding: 0; background: {{ $warna }}"></td>@endif
                @endforeach
            </tr>
        </table>
        <div style="margin-top: 5px">
            @foreach ($sebaran as [$nama, $jumlah, $warna])
                <span class="kotak" style="background: {{ $warna }}"></span>{{ $nama }}: {{ $jumlah }} unit ({{ $pct($bagi($jumlah, $kav['total'])) }}) &nbsp;&nbsp;
            @endforeach
        </div>
        <div class="gambar">Gambar 3. Distribusi status kavling.</div>
    </div>

    <table class="data">
        <thead><tr><th>Blok</th><th>Nomor Kavling</th><th>Tipe / Luas</th><th>Harga</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($kav['baris'] as $k)
                <tr><td>Blok {{ $k['blok'] }}</td><td>{{ $k['kode'] }}</td><td>{{ $k['tipe'] }} • {{ $k['luas'] ? angka($k['luas']) . ' m²' : 'luas belum final' }}{{ $k['ukuran'] ? ' (' . $k['ukuran'] . ')' : '' }}</td><td class="kanan">{{ $k['harga'] ? $rp($k['harga']) : '—' }}</td><td>{{ \App\Models\Kavling::LABEL_STATUS[$k['status']] ?? $k['status'] }}</td></tr>
            @empty
                <tr><td colspan="5">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 3. Agen --}}
    <h2>3. Laporan Agen &amp; Marketing</h2>
    <table class="data">
        <thead><tr><th>Jumlah Agen Tercatat</th><th>Transaksi Berhasil</th><th>Total Nilai Penjualan</th></tr></thead>
        <tbody><tr><td>{{ $agen['jumlah_agen'] }} agen</td><td>{{ $agen['transaksi'] }} transaksi</td><td>{{ $rp($agen['nilai']) }}</td></tr></tbody>
    </table>

    @if (! empty($agen['baris']))
        <div class="grafik">
            <div class="judul">Perbandingan Kinerja Agen</div>
            <table>
                @foreach ($agen['baris'] as $a)
                    <tr>
                        <td style="width: 24%">{{ $a['nama'] }}</td>
                        <td><div class="jalur"><div class="isi" style="width: {{ $bagi($a['nilai'], $agen['maks']) }}%; background: {{ $warnaAgen[$loop->index % 3] }}"></div></div></td>
                        <td class="kanan" style="width: 16%">{{ rupiah_singkat($a['nilai']) }}</td>
                    </tr>
                @endforeach
            </table>
            <div class="gambar">Gambar 4. Perbandingan nilai penjualan per agen.</div>
        </div>
    @endif

    <table class="data">
        <thead><tr><th>No</th><th>Nama Agen</th><th>Jumlah Transaksi Berhasil</th><th>Jumlah Kavling Terjual</th><th>Total Nilai Penjualan</th></tr></thead>
        <tbody>
            @forelse ($agen['baris'] as $a)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $a['nama'] }}</td><td>{{ $a['jumlah'] }}</td><td>{{ $a['unit'] }} Unit</td><td class="kanan">{{ $rp($a['nilai']) }}</td></tr>
            @empty
                <tr><td colspan="5">Belum ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 4. Angsuran & piutang --}}
    <h2>4. Laporan Angsuran &amp; Piutang</h2>
    <table class="data">
        <thead><tr><th>Indikator</th><th>Hasil</th></tr></thead>
        <tbody>
            <tr><td>Angsuran &amp; pelunasan diterima selama periode</td><td>{{ $rp($piutang['angsuran']) }}</td></tr>
            <tr><td>Sisa piutang akhir periode</td><td>{{ $rp($piutang['sisa']) }}</td></tr>
            <tr><td>Tagihan jatuh tempo</td><td>{{ $piutang['jatuh_tempo'] }} tagihan</td></tr>
            <tr><td>Tagihan terlambat</td><td>{{ $piutang['terlambat'] }} tagihan</td></tr>
        </tbody>
    </table>
    <table class="data">
        <thead><tr><th>No</th><th>Nama Konsumen</th><th>Nomor Transaksi</th><th>Total Tagihan</th><th>Pembayaran Diterima</th><th>Sisa Piutang</th><th>Jatuh Tempo</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($piutang['baris'] as $p)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $p['konsumen'] }}</td><td>{{ $p['kode'] }}</td><td class="kanan">{{ $rp($p['kewajiban']) }}</td><td class="kanan">{{ $rp($p['diterima']) }}</td><td class="kanan">{{ $rp($p['sisa']) }}</td><td>{{ tanggal($p['jatuh_tempo']) }}</td><td>{{ $p['status'] }}</td></tr>
            @empty
                <tr><td colspan="8">Tidak ada piutang.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 5. Kas proyek --}}
    <h2>5. Laporan Kas Proyek</h2>
    <table class="data">
        <thead><tr><th>Total Pemasukan</th><th>Total Pengeluaran</th><th>Saldo Kas Akhir Periode</th></tr></thead>
        <tbody><tr><td>{{ $rp($kas['masuk']) }}</td><td>{{ $rp($kas['keluar']) }}</td><td>{{ $rp($kas['saldo']) }}</td></tr></tbody>
    </table>
    <table class="data">
        <thead><tr><th>No</th><th>Tanggal</th><th>Jenis Transaksi</th><th>Kategori</th><th>Keterangan</th><th>Pemasukan</th><th>Pengeluaran</th></tr></thead>
        <tbody>
            @forelse ($kas['baris'] as $k)
                <tr><td>{{ $loop->iteration }}</td><td>{{ tanggal($k['tanggal']) }}</td><td>{{ $k['jenis'] === 'masuk' ? 'Kas Masuk' : 'Kas Keluar' }}</td><td>{{ $k['kategori'] }}</td><td>{{ $k['uraian'] }}</td><td class="kanan">{{ $k['jenis'] === 'masuk' ? $rp($k['nominal']) : '—' }}</td><td class="kanan">{{ $k['jenis'] === 'keluar' ? $rp($k['nominal']) : '—' }}</td></tr>
            @empty
                <tr><td colspan="7">Belum ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 6. RAB --}}
    <h2>6. Laporan RAB &amp; Realisasi</h2>
    <table class="data">
        <thead><tr><th>Total Anggaran RAB</th><th>Total Realisasi</th><th>Sisa Anggaran</th><th>Penyerapan</th></tr></thead>
        <tbody><tr><td>{{ $rp($rab['anggaran']) }}</td><td>{{ $rp($rab['realisasi']) }}</td><td>{{ $rp($rab['sisa']) }}</td><td>{{ $pct($rab['persen']) }}</td></tr></tbody>
    </table>
    <table class="data">
        <thead><tr><th>No</th><th>Kategori Anggaran</th><th>Anggaran RAB</th><th>Realisasi</th><th>Selisih Anggaran</th><th>Persentase Realisasi</th></tr></thead>
        <tbody>
            @forelse ($rab['baris'] as $b)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $b['kategori'] }}</td><td class="kanan">{{ $rp($b['anggaran']) }}</td><td class="kanan">{{ $rp($b['realisasi']) }}</td><td class="kanan">{{ $rp($b['selisih']) }}</td>
                    <td style="width: 20%">{{ $pct($b['persen']) }}<div class="jalur" style="height: 6px"><div style="height: 6px; width: {{ min(100, $b['persen']) }}%; background: #00701c"></div></div></td></tr>
            @empty
                <tr><td colspan="6">Belum ada RAB pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 7. Alokasi cashflow --}}
    <h2>7. Laporan Alokasi Cashflow</h2>
    <table class="data">
        <thead><tr><th>Total Rencana Alokasi</th><th>Total Realisasi Alokasi</th><th>Selisih</th><th>Persentase Realisasi</th></tr></thead>
        <tbody><tr><td>{{ $rp($alok['rencana']) }}</td><td>{{ $rp($alok['realisasi']) }}</td><td>{{ $rp($alok['selisih']) }}</td><td>{{ $pct($alok['persen']) }}</td></tr></tbody>
    </table>
    <table class="data">
        <thead><tr><th>No</th><th>Kategori / Tujuan Alokasi</th><th>Nilai Rencana</th><th>Nilai Realisasi</th><th>Selisih</th><th>Persentase Realisasi</th></tr></thead>
        <tbody>
            @foreach ($alok['baris'] as $b)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $b['label'] }}</td><td class="kanan">{{ $rp($b['rencana']) }}</td><td class="kanan">{{ $rp($b['realisasi']) }}</td><td class="kanan">{{ $rp($b['selisih']) }}</td><td>{{ $pct($b['persen']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>