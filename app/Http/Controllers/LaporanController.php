<?php

namespace App\Http\Controllers;

use App\Models\KasTransaksi;
use App\Models\Laporan;
use App\Models\Pembayaran;
use App\Models\TransaksiPenjualan;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\LaporanService;

class LaporanController extends Controller
{
    public function index(Request $request, LaporanService $laporan)
    {
        $d = $this->data($request);

        return view('laporan.index', $d + ['l' => $laporan->susun($d['mulai'], $d['akhir'])]);
    }

    public function generate(Request $request, LaporanService $susunan)
    {
        $d = $this->data($request);
        $payload = $d;
        $payload['detail'] = $susunan->susun($d['mulai'], $d['akhir']); // isi lengkap halaman laporan
        $payload['mulai'] = $d['mulai']->toDateString();
        $payload['akhir'] = $d['akhir']->toDateString();
        $payload['pembayaran'] = $d['pembayaran']->map(fn ($p) => ['tanggal' => $p->tanggal->toDateString(), 'kode' => $p->kode, 'nama' => $p->transaksi?->konsumen?->nama_lengkap, 'kavling' => $p->transaksi?->kavling?->kode_kavling, 'metode' => $p->label_metode, 'nominal' => (float) $p->nominal])->values()->all();
        $payload['penjualan'] = $d['penjualan']->map(fn ($t) => ['tanggal' => $t->tanggal->toDateString(), 'kode' => $t->kode_transaksi, 'nama' => $t->konsumen?->nama_lengkap, 'kavling' => $t->kavling?->kode_kavling, 'nilai' => (float) $t->nilai_jual])->values()->all();
        unset($payload['tahunOpsi'], $payload['mulai'], $payload['akhir']);
        $laporan = Laporan::create($this->atribut($d) + ['data' => $payload, 'dibuat_oleh' => auth()->id()]);

        return redirect()->route('laporan.arsip')->with('success', 'Laporan berhasil dibuat dan disimpan ke Arsip Laporan.');
    }

    public function arsip(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $tahun = (string) $request->query('tahun');
        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];

        // Kolom "data" tidak diambil supaya daftar arsip tetap ringan
        $semua = Laporan::latest()->latest('id')
            ->get(['id', 'jenis', 'tahun', 'bulan', 'triwulan', 'created_at'])
            ->map(function ($l) use ($romawi) {
                $awal = (((int) $l->triwulan) - 1) * 3 + 1;

                [$jenis, $periode, $nama] = match ($l->jenis) {
                    'tahunan' => ['Tahunan', (string) $l->tahun, 'Tahun ' . $l->tahun],
                    'triwulan' => [
                        'Triwulan ' . $romawi[(int) $l->triwulan],
                        tanggal(Carbon::create($l->tahun, $awal, 1), 'F') . ' - ' . tanggal(Carbon::create($l->tahun, $awal + 2, 1), 'F Y'),
                        'Triwulan ' . $romawi[(int) $l->triwulan] . ' ' . $l->tahun,
                    ],
                    default => [
                        'Bulanan',
                        tanggal(Carbon::create($l->tahun, $l->bulan, 1), 'F Y'),
                        tanggal(Carbon::create($l->tahun, $l->bulan, 1), 'F Y'),
                    ],
                };

                $l->nama_laporan = 'Laporan Rekapitulasi Proyek — ' . $nama;
                $l->label_jenis = $jenis;
                $l->label_periode = $periode;

                return $l;
            });

        $hasil = $semua
            ->when($tahun !== '', fn ($c) => $c->filter(fn ($l) => (string) $l->tahun === $tahun))
            ->when($cari !== '', fn ($c) => $c->filter(fn ($l) => str($l->nama_laporan . ' ' . $l->label_periode)->lower()->contains(str($cari)->lower()->toString())))
            ->values();

        $perHalaman = 10;
        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $laporans = new LengthAwarePaginator(
            $hasil->forPage($halaman, $perHalaman)->values(),
            $hasil->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('laporan.arsip', [
            'laporans'  => $laporans,
            'total'     => $semua->count(),
            'tahunOpsi' => $semua->pluck('tahun')->unique()->sortDesc()->values(),
            'cari'      => $cari,
            'tahun'     => $tahun,
        ]);
    }

    public function destroy(Laporan $laporan)
    {
        $laporan->delete();

        return back()->with('success', 'Laporan dihapus dari arsip.');
    }

    /** Klik nama laporan: PDF ditampilkan di browser, tidak diunduh. */
    public function show(Laporan $laporan)
    {
        return $this->keluarkan($laporan, 'stream');
    }

    public function pdf(Laporan $laporan)
    {
        return $this->keluarkan($laporan, 'download');
    }

    private function keluarkan(Laporan $laporan, string $cara)
    {
        // Arsip yang dibuat sebelum format baru tidak menyimpan rinciannya
        if (empty($laporan->data['detail'])) {
            return redirect()->route('laporan.arsip')->with('error', 'Arsip ini dibuat dengan format lama. Buat ulang laporannya lalu simpan ke arsip.');
        }

        return Pdf::loadView('laporan.pdf', compact('laporan'))->setPaper('a4', 'portrait')->{$cara}('Laporan-' . str($laporan->judul)->slug() . '.pdf');
    }

    /** Kolom tabel laporans selain isi datanya. */
    private function atribut(array $d): array
    {
        $judul = $d['jenis'] === 'tahunan' ? 'Tahun ' . $d['tahun'] : ($d['jenis'] === 'triwulan' ? 'Triwulan ' . $d['triwulan'] . ' · ' . $d['tahun'] : tanggal($d['mulai'], 'F Y'));

        return ['jenis' => $d['jenis'], 'tahun' => $d['tahun'], 'bulan' => $d['jenis'] === 'bulanan' ? $d['bulan'] : null, 'triwulan' => $d['jenis'] === 'triwulan' ? $d['triwulan'] : null, 'mulai' => $d['mulai'], 'akhir' => $d['akhir'], 'judul' => $judul];
    }

    private function data(Request $request): array
    {
        $jenis = in_array($request->input('jenis'), ['bulanan', 'triwulan', 'tahunan'], true) ? $request->input('jenis') : 'bulanan';
        $tahunOpsi = collect([now()->year])
            ->merge(KasTransaksi::selectRaw('YEAR(tanggal) tahun')->distinct()->pluck('tahun'))
            ->merge(Pembayaran::selectRaw('YEAR(tanggal) tahun')->distinct()->pluck('tahun'))
            ->merge(TransaksiPenjualan::selectRaw('YEAR(tanggal) tahun')->distinct()->pluck('tahun'))
            ->unique()->map(fn ($tahun) => (int) $tahun)->sortDesc()->values();
        $tahun = (int) $request->input('tahun', now()->year);
        if (! $tahunOpsi->contains($tahun)) $tahun = now()->year;
        $bulan = max(1, min(12, (int) $request->input('bulan', now()->month)));
        $triwulan = max(1, min(4, (int) $request->input('triwulan', (int) ceil(now()->month / 3))));
        $bulanMulai = match ($jenis) { 'tahunan' => 1, 'triwulan' => ($triwulan - 1) * 3 + 1, default => $bulan };
        $jumlahBulan = $jenis === 'tahunan' ? 12 : ($jenis === 'triwulan' ? 3 : 1);
        $mulai = Carbon::create($tahun, $bulanMulai, 1)->startOfMonth();
        $akhir = $mulai->copy()->addMonths($jumlahBulan - 1)->endOfMonth();

        $kas = KasTransaksi::whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()]);
        $pembayaran = Pembayaran::with(['transaksi.konsumen', 'transaksi.kavling'])->whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()])->latest('tanggal')->latest('id')->get();
        $penjualan = TransaksiPenjualan::with(['konsumen', 'kavling'])->whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()])->whereNotIn('status', ['batal', 'menunggu'])->latest('tanggal')->get();
        $kasMasuk = (float) (clone $kas)->where('jenis', 'masuk')->sum('nominal');
        $kasKeluar = (float) (clone $kas)->where('jenis', 'keluar')->sum('nominal');
        $rincian = collect(range(0, $jumlahBulan - 1))->map(function ($i) use ($mulai, $kas, $pembayaran, $penjualan) {
            $awal = $mulai->copy()->addMonths($i)->startOfMonth(); $akhir = $awal->copy()->endOfMonth();
            $masuk = (float) (clone $kas)->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])->where('jenis', 'masuk')->sum('nominal');
            $keluar = (float) (clone $kas)->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])->where('jenis', 'keluar')->sum('nominal');
            return ['label' => tanggal($awal, 'M Y'), 'masuk' => $masuk, 'keluar' => $keluar, 'saldo' => $masuk - $keluar,
                'pembayaran' => $pembayaran->filter(fn ($p) => $p->tanggal->between($awal, $akhir))->count(),
                'penjualan' => $penjualan->filter(fn ($t) => $t->tanggal->between($awal, $akhir))->count()];
        });

        return compact('jenis', 'tahun', 'tahunOpsi', 'bulan', 'triwulan', 'mulai', 'akhir', 'kasMasuk', 'kasKeluar', 'pembayaran', 'penjualan', 'rincian');
    }
}