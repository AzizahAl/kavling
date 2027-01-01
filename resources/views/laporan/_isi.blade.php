@php
    $rp = fn ($n) => rupiah($n);
    $kosong = fn ($kolom) => '<tr><td colspan="' . $kolom . '" class="tengah">Belum ada data pada periode ini.</td></tr>';
    $persen = fn ($n, $t) => angka($t > 0 ? $n / $t * 100 : 0, 1) . '%';
@endphp
<div class="lap-kotak lap-isi">
    <section id="lap-penjualan" class="lap-bagian pertama">
        <h2>1. Laporan Penjualan Kavling</h2>
        <p class="lap-sub">Rekapitulasi transaksi penjualan periode {{ $judulPeriode }}</p>
        <div class="lap-angka">
            <div><small>Jumlah Transaksi Berhasil</small><b>{{ $L['jumlahJual'] }} Transaksi</b></div>
            <div><small>Total Nilai Penjualan</small><b class="hijau-teks">{{ $rp($L['nilaiJual']) }}</b></div>
            <div><small>Rata-rata Nilai Transaksi</small><b>{{ $rp($L['jumlahJual'] ? $L['nilaiJual'] / $L['jumlahJual'] : 0) }}</b></div>
        </div>
        <div class="lap-dua">
            <div class="lap-kotak lap-panel">
                <h3>Grafik Tren Penjualan Bulanan</h3>
                <p>Jumlah unit terjual per bulan ({{ $tahun }})</p>
                <div class="lap-grafik">
                    @foreach ($L['tren'] as $bln => $t)
                        <div title="{{ $t['unit'] }} unit"><i style="height: {{ $t['tinggi'] * 0.82 }}%"></i>{{ $bln }}</div>
                    @endforeach
                </div>
            </div>
            <div class="lap-kotak lap-panel">
                <h3>Rekap Status Transaksi</h3>
                <p>Dari total {{ $L['totalUnit'] }} unit s.d. {{ tanggal($akhir) }} (status terkini)</p>
                <div class="lap-rekap">
                    @foreach ($L['rekap'] as [$nama, $unit, $nilai, $lebar, $warna])
                        <div><span><span class="lap-titik" style="background: {{ $warna }}"></span>{{ $nama }}</span><span>{{ $unit }}</span></div>
                        <div class="lap-garis" style="margin-top:6px"><i style="width: {{ $lebar }}%; background: {{ $warna }}"></i></div>
                        <small>{{ $nilai }}</small>
                    @endforeach
                    <div style="border-top:1px solid #e0e4ee;padding-top:12px"><span>Rata-rata Nilai Kavling</span><span>{{ $rp($L['rataKavling']) }}</span></div>
                </div>
            </div>
        </div>
        <div class="lap-gulir"><table>
            <thead><tr><th>Nomor</th><th>Nomor Transaksi</th><th>Tanggal Transaksi</th><th>Nama Konsumen</th><th>Nomor Kavling</th><th>Nama Agen</th><th class="kanan">Nilai Transaksi</th><th class="tengah">Status Transaksi</th></tr></thead>
            <tbody>
                @forelse ($L['transaksi'] as [$no, $tgl, $nama, $blok, $namaAgen, $nilai, $st, $warna])
                    <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $no }}</td><td>{{ $tgl }}</td><td class="tebal">{{ $nama }}</td><td>{{ $blok }}</td><td>{{ $namaAgen }}</td><td class="kanan tebal">Rp {{ $nilai }}</td><td class="tengah"><span class="lap-pil {{ $warna }}">{{ $st }}</span></td></tr>
                @empty {!! $kosong(8) !!}
                @endforelse
            </tbody>
        </table></div>
    </section>

    @php $s = $L['status']; @endphp
    <section id="lap-kavling" class="lap-kotak lap-bagian">
        <h2>2. Laporan Data Kavling</h2>
        <p class="lap-sub">Status ketersediaan unit kavling Tectona Residen saat ini</p>
        <div class="lap-angka">
            <div><small>Total Kavling</small><b>{{ $s['total'] }}</b></div>
            <div><small>Tersedia</small><b class="hijau-teks">{{ $s['tersedia'] }}</b></div>
            <div><small>Reservasi / Booking</small><b class="emas-teks">{{ $s['booking'] }}</b></div>
            <div><small>DP</small><b>{{ $s['dp'] }}</b></div>
            <div><small>Terjual</small><b>{{ $s['terjual'] }}</b></div>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:600"><span>Distribusi Status Kavling ({{ $s['total'] }} Unit)</span><span>{{ $persen($s['terjual'], $s['total']) }} Terjual</span></div>
        <div class="lap-sebar">
            @foreach ($L['sebar'] as [$lebar, $warna])<i style="width:{{ $lebar }}%;background:{{ $warna }}"></i>@endforeach
        </div>
        <div class="lap-gulir"><table>
            <thead><tr><th>Blok</th><th>Nomor Kavling</th><th>Tipe / Luas</th><th class="kanan">Harga</th><th class="tengah">Status</th></tr></thead>
            <tbody>
                @forelse ($L['kavling'] as [$blok, $no, $tipe, $harga, $st, $warna])
                    <tr><td class="tebal">{{ $blok }}</td><td>{{ $no }}</td><td>{{ $tipe }}</td><td class="kanan tebal">Rp {{ $harga }}</td><td class="tengah"><span class="lap-pil {{ $warna }}">{{ $st }}</span></td></tr>
                @empty {!! $kosong(5) !!}
                @endforelse
            </tbody>
        </table></div>
    </section>

    <section id="lap-agen" class="lap-kotak lap-bagian">
        <h2>3. Laporan Agen &amp; Marketing</h2>
        <p class="lap-sub">Kinerja penjualan tim pemasaran periode {{ $judulPeriode }}</p>
        <div class="lap-angka">
            <div><small>Jumlah Agen Tercatat</small><b>{{ $L['jumlahAgen'] }} Agen</b></div>
            <div><small>Total Transaksi Berhasil</small><b>{{ $L['jumlahJual'] }} Transaksi</b></div>
            <div><small>Total Nilai Penjualan</small><b>{{ $rp($L['nilaiJual']) }}</b></div>
        </div>
        <div class="lap-kotak lap-banding">
            <h3>Perbandingan Kinerja Agen (3 teratas)</h3>
            @foreach ($L['kinerja'] as [$nama, $nilai, $lebar, $warna])
                <div><span>{{ $nama }}</span><span class="lap-garis"><i style="width: {{ $lebar }}%; background: {{ $warna }}"></i></span><b>{{ $nilai }}</b></div>
            @endforeach
        </div>
        <div class="lap-gulir"><table>
            <thead><tr><th>Nomor</th><th>Nama Agen</th><th class="tengah">Jumlah Transaksi Berhasil</th><th class="tengah">Jumlah Kavling Terjual</th><th class="kanan">Total Nilai Penjualan</th></tr></thead>
            <tbody>
                @forelse ($L['agen'] as $a)
                    <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $a['nama'] }}</td><td class="tengah">{{ $a['unit'] }}</td><td class="tengah">{{ $a['unit'] }} Unit</td><td class="kanan tebal">{{ $rp($a['nilai']) }}</td></tr>
                @empty {!! $kosong(5) !!}
                @endforelse
            </tbody>
        </table></div>
    </section>

    <section id="lap-piutang" class="lap-kotak lap-bagian">
        <h2>4. Laporan Angsuran &amp; Piutang</h2>
        <p class="lap-sub">Penerimaan angsuran dan sisa piutang konsumen s.d. {{ tanggal($akhir) }}</p>
        <div class="lap-angka">
            <div><small>Angsuran Diterima</small><b class="hijau-teks">{{ $rp($L['angsuranDiterima']) }}</b></div>
            <div><small>Sisa Piutang Akhir</small><b class="emas-teks">{{ $rp($L['totalPiutang']) }}</b></div>
            <div><small>Tagihan Jatuh Tempo</small><b>{{ $L['jatuhTempo'] }} Tagihan</b></div>
            <div><small>Tagihan Terlambat</small><b class="merah-teks">{{ $L['terlambat'] }} Tagihan</b></div>
        </div>
        <div class="lap-gulir"><table>
            <thead><tr><th>Nomor</th><th>Nama Konsumen</th><th>Nomor Transaksi</th><th class="kanan">Total Kewajiban</th><th class="kanan">Pembayaran Diterima</th><th class="kanan">Sisa Piutang</th><th>Jatuh Tempo</th><th class="tengah">Status</th></tr></thead>
            <tbody>
                @forelse ($L['piutang'] as [$nama, $no, $total, $bayar, $sisa, $tempo, $st, $warna])
                    <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $nama }}</td><td>{{ $no }}</td><td class="kanan">Rp {{ $total }}</td><td class="kanan tebal hijau-teks">Rp {{ $bayar }}</td><td class="kanan tebal">Rp {{ $sisa }}</td><td>{{ $tempo }}</td><td class="tengah"><span class="lap-pil {{ $warna }}">{{ $st }}</span></td></tr>
                @empty {!! $kosong(8) !!}
                @endforelse
            </tbody>
        </table></div>
    </section>

    <section id="lap-kas" class="lap-kotak lap-bagian">
        <h2>5. Laporan Kas Proyek</h2>
        <p class="lap-sub">Arus kas masuk dan keluar periode {{ $judulPeriode }}</p>
        <div class="lap-angka">
            <div><small>Total Pemasukan</small><b class="hijau-teks">{{ $rp($L['masuk']) }}</b></div>
            <div><small>Total Pengeluaran</small><b class="merah-teks">{{ $rp($L['keluar']) }}</b></div>
            <div><small>Saldo Kas Akhir Periode</small><b>{{ $rp($L['saldoAkhir']) }}</b></div>
        </div>
        <div class="lap-gulir"><table>
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Jenis Transaksi</th><th>Kategori</th><th>Keterangan</th><th class="kanan">Pemasukan</th><th class="kanan">Pengeluaran</th></tr></thead>
            <tbody>
                @forelse ($L['kas'] as [$tgl, $jenisKas, $kategori, $ket, $masuk, $keluar])
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $tgl }}</td><td>{{ $jenisKas }}</td><td>{{ $kategori }}</td><td>{{ $ket }}</td><td class="kanan tebal hijau-teks">{{ $masuk ?? '-' }}</td><td class="kanan tebal merah-teks">{{ $keluar ?? '-' }}</td></tr>
                @empty {!! $kosong(7) !!}
                @endforelse
            </tbody>
        </table></div>
    </section>

    <section class="lap-kotak lap-bagian">
        <h2>6. Laporan RAB &amp; Realisasi</h2>
        <p class="lap-sub">Rencana anggaran biaya terhadap realisasi periode {{ $judulPeriode }}</p>
        <div class="lap-angka">
            <div><small>Total Anggaran RAB</small><b>{{ $rp($L['totalRab']) }}</b></div>
            <div><small>Total Realisasi</small><b>{{ $rp($L['totalRealisasi']) }}</b></div>
            <div><small>Sisa Anggaran</small><b class="hijau-teks">{{ $rp($L['totalRab'] - $L['totalRealisasi']) }}</b></div>
            <div><small>Persentase Penyerapan</small><b>{{ $persen($L['totalRealisasi'], $L['totalRab']) }}</b></div>
        </div>
        <div class="lap-gulir"><table>
            <thead><tr><th>Nomor</th><th>Kategori Anggaran</th><th class="kanan">Anggaran RAB</th><th class="kanan">Realisasi</th><th class="kanan">Selisih Anggaran</th><th>Persentase Realisasi</th></tr></thead>
            <tbody>
                @forelse ($L['rab'] as [$kategori, $anggaran, $realisasi, $selisih, $p])
                    <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $kategori }}</td><td class="kanan">Rp {{ $anggaran }}</td><td class="kanan">Rp {{ $realisasi }}</td><td class="kanan hijau-teks">Rp {{ $selisih }}</td><td><span class="lap-persen"><span class="lap-garis"><i style="width: {{ min(100, $p) }}%; background:#00701c"></i></span><b>{{ $p }}%</b></span></td></tr>
                @empty {!! $kosong(6) !!}
                @endforelse
            </tbody>
        </table></div>
    </section>

    <section class="lap-kotak lap-bagian">
        <h2>7. Laporan Alokasi Cashflow</h2>
        <p class="lap-sub">Alokasi dana masuk dan pemakaiannya per pos periode {{ $judulPeriode }}</p>
        <div class="lap-angka">
            <div><small>Total Rencana Alokasi</small><b>{{ $rp($L['totalRencana']) }}</b></div>
            <div><small>Total Realisasi Alokasi</small><b>{{ $rp($L['totalPakai']) }}</b></div>
            <div><small>Selisih</small><b class="emas-teks">{{ $rp($L['totalRencana'] - $L['totalPakai']) }}</b></div>
            <div><small>Persentase Realisasi</small><b class="hijau-teks">{{ $persen($L['totalPakai'], $L['totalRencana']) }}</b></div>
        </div>
        <div class="lap-gulir"><table>
            <thead><tr><th>Nomor</th><th>Kategori / Tujuan Alokasi</th><th class="kanan">Nilai Rencana</th><th class="kanan">Nilai Realisasi</th><th class="kanan">Selisih</th><th class="kanan">Persentase Realisasi</th></tr></thead>
            <tbody>
                @foreach ($L['alokasi'] as [$kategori, $rencana, $realisasi, $selisih, $p])
                    <tr><td>{{ $loop->iteration }}</td><td class="tebal">{{ $kategori }}</td><td class="kanan">Rp {{ $rencana }}</td><td class="kanan">Rp {{ $realisasi }}</td><td class="kanan">Rp {{ $selisih }}</td><td class="kanan tebal hijau-teks">{{ $p }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
</div>

{{-- Popup konfirmasi sebelum membuat PDF --}}
<style>
    .lap-dialog { margin: auto; width: min(380px, calc(100% - 32px)); padding: 22px; border: 0; border-radius: 12px; text-align: center; color: #131b2e; }
    .lap-dialog::backdrop { background: rgb(15 23 20 / .55); }
    .lap-dialog i { display: inline-flex; width: 46px; height: 46px; align-items: center; justify-content: center; border-radius: 50%; background: #ffe08a; color: #6d4f00; font: 700 24px/1 sans-serif; }
    .lap-dialog h3 { margin: 12px 0 6px; font-size: 18px; font-weight: 700; }
    .lap-dialog p { font-size: 13px; color: #5b6275; }
    .lap-dialog div { display: flex; justify-content: center; gap: 10px; margin-top: 18px; }
</style>
<dialog id="lap-konfirmasi" class="lap-dialog no-print">
    <i>!</i>
    <h3>Buat Laporan?</h3>
    <p>Laporan PDF akan dibuat untuk periode <strong id="lap-periode"></strong>. Pastikan periodenya sudah benar.</p>
    <div>
        <button type="button" class="lap-tombol garis" data-batal>Batal</button>
        <button type="button" class="lap-tombol" data-buat>Buat Laporan</button>
    </div>
</dialog>
<script>
(() => {
    const form = document.querySelector('.lap-filter');
    const dialog = document.getElementById('lap-konfirmasi');

    form.querySelector('button[type="submit"]').addEventListener('click', (e) => {
        e.preventDefault();
        const pilih = (n) => form.elements[n]?.selectedOptions?.[0]?.text ?? '';
        document.getElementById('lap-periode').textContent =
            [pilih('bulan') || pilih('triwulan'), pilih('tahun')].filter(Boolean).join(' ');
        dialog.showModal();
    });

    dialog.querySelector('[data-batal]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-buat]').addEventListener('click', () => {
        const query = new URLSearchParams(new FormData(form));
        query.set('pdf', '1');
        window.open(form.action + '?' + query, '_blank');
        dialog.close();
    });
})();
</script>