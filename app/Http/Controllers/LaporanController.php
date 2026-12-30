<?php

namespace App\Http\Controllers;

use App\Models\KasTransaksi;
use App\Models\Laporan;
use App\Models\Pembayaran;
use App\Models\TransaksiPenjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        return view('laporan.index', $this->data($request));
    }

    public function generate(Request $request)
    {
        $d = $this->data($request);
        $payload = $d;
        $payload['mulai'] = $d['mulai']->toDateString();
        $payload['akhir'] = $d['akhir']->toDateString();
        $payload['pembayaran'] = $d['pembayaran']->map(fn ($p) => ['tanggal' => $p->tanggal->toDateString(), 'kode' => $p->kode, 'nama' => $p->transaksi?->konsumen?->nama_lengkap, 'kavling' => $p->transaksi?->kavling?->kode_kavling, 'metode' => $p->label_metode, 'nominal' => (float) $p->nominal])->values()->all();
        $payload['penjualan'] = $d['penjualan']->map(fn ($t) => ['tanggal' => $t->tanggal->toDateString(), 'kode' => $t->kode_transaksi, 'nama' => $t->konsumen?->nama_lengkap, 'kavling' => $t->kavling?->kode_kavling, 'nilai' => (float) $t->nilai_jual])->values()->all();
        unset($payload['tahunOpsi'], $payload['mulai'], $payload['akhir']);
        $judul = $d['jenis'] === 'tahunan' ? 'Tahun ' . $d['tahun'] : ($d['jenis'] === 'triwulan' ? 'Triwulan ' . $d['triwulan'] . ' · ' . $d['tahun'] : tanggal($d['mulai'], 'F Y'));
        $laporan = Laporan::create(['jenis' => $d['jenis'], 'tahun' => $d['tahun'], 'bulan' => $d['jenis'] === 'bulanan' ? $d['bulan'] : null, 'triwulan' => $d['jenis'] === 'triwulan' ? $d['triwulan'] : null, 'mulai' => $d['mulai'], 'akhir' => $d['akhir'], 'judul' => $judul, 'data' => $payload, 'dibuat_oleh' => auth()->id()]);
        return redirect()->route('laporan.arsip.show', $laporan)->with('success', 'Laporan berhasil digenerate dan disimpan ke Arsip Laporan.');
    }

    public function arsip()
    {
        return view('laporan.arsip', ['laporans' => Laporan::latest()->get()]);
    }

    public function show(Laporan $laporan)
    {
        return view('laporan.show', compact('laporan'));
    }

    public function pdf(Laporan $laporan)
    {
        return Pdf::loadView('laporan.pdf', compact('laporan'))->setPaper('a4', 'portrait')->download('Laporan-' . str($laporan->judul)->slug() . '.pdf');
    }

    private function data(Request $request): array
    {
        $jenis = in_array($request->input('jenis'), ['bulanan', 'triwulan', 'tahunan'], true) ? $request->input('jenis') : 'bulanan';
        $tahunOpsi = collect([now()->year])
            ->merge(KasTransaksi::selectRaw('YEAR(tanggal) tahun')->distinct()->pluck('tahun'))
            ->merge(Pembayaran::selectRaw('YEAR(tanggal) tahun')->distinct()->pluck('tahun'))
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
