<?php

namespace App\Http\Controllers;

use App\Models\Agen;
use App\Models\KasTransaksi;
use App\Models\Kavling;
use App\Models\Pembayaran;
use App\Models\Rab;
use App\Models\TransaksiPenjualan;
use App\Services\AlokasiService;
use App\Services\AngsuranService;
use App\Services\HargaService;
use App\Services\KomisiService;
use App\Services\LeadService;
use App\Services\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Semua angka dashboard diambil dari database (padanan sheet DASHBOARD di Excel). */
class DashboardController extends Controller
{
    public function index(HargaService $harga, AlokasiService $alokasi, LeadService $lead, KomisiService $komisi, AngsuranService $angsuran)
    {
        // Filter tahun dashboard. Tanpa filter = tahun saat dashboard dibuka.
        $tahunIni = now()->year;
        $tahun = (int) request('tahun', $tahunIni);
        if ($tahun < 2000 || $tahun > $tahunIni + 1) $tahun = $tahunIni;
        $awalTahun = Carbon::create($tahun, 1, 1)->startOfDay();
        $akhirTahun = $awalTahun->copy()->endOfYear();

        $tahunOpsi = KasTransaksi::query()->selectRaw('YEAR(tanggal) tahun')->distinct()->pluck('tahun')
            ->merge(TransaksiPenjualan::query()->selectRaw('YEAR(tanggal) tahun')->distinct()->pluck('tahun'))
            ->push($tahunIni)->filter()->map(fn ($y) => (int) $y)->unique()->sortDesc()->values();

        // Status kavling tidak punya riwayat, jadi selalu kondisi saat ini
        $jumlahStatus = Kavling::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');
        $totalKavling = (int) $jumlahStatus->sum();

        // Penjualan: transaksi pada tahun terpilih
        $aktif = TransaksiPenjualan::berjalan()->whereBetween('tanggal', [$awalTahun, $akhirTahun]);
        $nilaiJual = (float) (clone $aktif)->sum('nilai_jual');

        // Piutang, kas, dan RAB: posisi sampai akhir tahun terpilih
        $nilaiKumulatif = (float) TransaksiPenjualan::berjalan()->whereDate('tanggal', '<=', $akhirTahun)->sum('nilai_jual');
        $pokok = (float) DB::table('pembayarans')->join('transaksi_penjualans as t', 't.id', '=', 'pembayarans.transaksi_id')
            ->whereNotIn('t.status', ['batal', 'menunggu'])->whereIn('pembayarans.jenis', TransaksiPenjualan::JENIS_POKOK)
            ->whereDate('t.tanggal', '<=', $akhirTahun)->whereDate('pembayarans.tanggal', '<=', $akhirTahun)
            ->sum('pembayarans.nominal');
        $kasMasuk = (float) KasTransaksi::where('jenis', 'masuk')->whereDate('tanggal', '<=', $akhirTahun)->sum('nominal');
        $kasKeluar = (float) KasTransaksi::where('jenis', 'keluar')->whereDate('tanggal', '<=', $akhirTahun)->sum('nominal');
        $anggaranRab = (float) Rab::sum('anggaran');
        $realisasiRab = (float) KasTransaksi::where('jenis', 'keluar')->whereNotNull('rab_id')->whereDate('tanggal', '<=', $akhirTahun)->sum('nominal');

        // Deret Januari-Desember tahun terpilih (penjualan & arus kas)
        $bulan = collect(range(1, 12))->map(fn ($b) => sprintf('%04d-%02d', $tahun, $b));
        $perBulan = fn ($q, string $isi) => $q->whereBetween('tanggal', [$awalTahun, $akhirTahun])
            ->selectRaw("DATE_FORMAT(tanggal, '%Y-%m') b, {$isi} n")->groupBy('b')->pluck('n', 'b');
        $jualBulan = $perBulan(TransaksiPenjualan::berjalan(), 'SUM(nilai_jual)');
        $unitBulan = $perBulan(TransaksiPenjualan::berjalan(), 'COUNT(*)');
        $masukKas = $perBulan(KasTransaksi::where('jenis', 'masuk'), 'SUM(nominal)');
        $keluarKas = $perBulan(KasTransaksi::where('jenis', 'keluar'), 'SUM(nominal)');
        $labelBulan = $bulan->map(fn ($b) => tanggal(Carbon::createFromFormat('Y-m-d', $b . '-01'), 'M'))->all();

        // Agen teratas: closing (lead) & nilai penjualan
        $totalLead = $lead->totalPerAgen();
        $agenTop = Agen::where('aktif', true)->get()
            ->map(fn ($a) => (object) [
                'agen'      => $a,
                'lead'      => (int) ($totalLead[$a->id]->lead ?? 0),
                'prospek'   => (int) ($totalLead[$a->id]->prospek ?? 0),
                'closing'   => (int) ($totalLead[$a->id]->closing ?? 0),
                'penjualan' => $komisi->ringkasan($a)['nilai_penjualan'],
            ])
            ->sortByDesc(fn ($x) => [$x->closing, $x->penjualan])->take(5)->values();

        // Tahun berjalan: bulan ini. Tahun lain: setahun penuh.
        $funnel = $tahun === $tahunIni
            ? $lead->rekapPerAgen(now()->startOfMonth(), now()->endOfMonth())
            : $lead->rekapPerAgen($awalTahun, $akhirTahun);

        // Piutang terlambat
        $terlambat = TransaksiPenjualan::berjalan()->where('jenis_pembayaran', 'angsuran')->where('status', '!=', 'lunas')
            ->whereDate('tanggal', '<=', $akhirTahun)
            ->with(['konsumen', 'kavling', 'pembayarans', 'jadwalAngsurans'])->get()
            ->map(fn ($t) => (object) ['t' => $t])
            ->map(function ($x) use ($angsuran) {
                $r = $angsuran->ringkasan($x->t);
                $x->tunggakan = $r['tunggakan'];
                $x->hari = $r['hari_telat_maks'];

                return $x;
            })
            ->where('tunggakan', '>', 0)->sortByDesc('hari')->take(5)->values();

        $pos = $alokasi->posisiPos();

        return view('dashboard', [
            'status'      => $jumlahStatus,
            'totalKavling' => $totalKavling,
            'stats'       => [
                'harga_aktif'  => $harga->hargaAktif(),
                'tahap'        => $harga->nomorTahapAktif(),
                'jumlah_tahap' => $harga->daftarTahap()->count(),
                'menuju_naik'  => $harga->menujuNaik(),
                'nilai_jual'   => $nilaiJual,
                'transaksi'    => (clone $aktif)->count(),
                'uang_masuk'   => (float) Pembayaran::whereHas('transaksi', fn ($q) => $q->berjalan())->whereBetween('tanggal', [$awalTahun, $akhirTahun])->sum('nominal'),
                'pokok'        => $pokok,
                'nilai_kumulatif' => $nilaiKumulatif,
                'piutang'      => $nilaiKumulatif - $pokok,
                'kas_masuk'    => $kasMasuk,
                'kas_keluar'   => $kasKeluar,
                'saldo'        => $kasMasuk - $kasKeluar,
                'anggaran_rab' => $anggaranRab,
                'realisasi_rab' => $realisasiRab,
            ],
            'grafik'      => [
                'label'  => $labelBulan,
                'jual'   => $bulan->map(fn ($b) => (float) ($jualBulan[$b] ?? 0))->all(),
                'unit'   => $bulan->map(fn ($b) => (int) ($unitBulan[$b] ?? 0))->all(),
                'kas'    => [
                    'label'  => $labelBulan,
                    'masuk'  => $bulan->map(fn ($b) => (float) ($masukKas[$b] ?? 0))->all(),
                    'keluar' => $bulan->map(fn ($b) => (float) ($keluarKas[$b] ?? 0))->all(),
                ],
            ],
            'tahun'      => $tahun,
            'tahunOpsi'  => $tahunOpsi,
            'transaksiTerbaru' => TransaksiPenjualan::where('status', '!=', 'menunggu')->whereBetween('tanggal', [$awalTahun, $akhirTahun])->with(['konsumen', 'kavling'])->denganRingkasan()->latest('tanggal')->latest('id')->limit(6)->get(),
            'agenTop'     => $agenTop,
            'funnel'      => ['lead' => $funnel->sum('lead'), 'prospek' => $funnel->sum('prospek'), 'closing' => $funnel->sum('closing')],
            'terlambat'   => $terlambat,
            'pos'         => $pos,
            'laba'        => $alokasi->kelayakanLaba($pos),
            'tanah'       => app(\App\Services\KewajibanTanahService::class)->ringkasan(),
            'menunggu'    => TransaksiPenjualan::menunggu()->with(['konsumen', 'kavling'])->orderBy('batas_tahan')->get(),
            'baseline'    => [
                'Luas Lahan'  => angka(Pengaturan::get('luas_lahan_are'), 2) . ' are',
                'Jalan Dalam' => angka(Pengaturan::get('lebar_jalan_m'), 1) . ' m',
                'Prima'       => Kavling::where('tipe', 'Prima')->count() . ' kavling',
                'Standard'    => Kavling::where('tipe', 'like', 'Standard%')->count() . ' kavling',
                'Legal Lahan' => Pengaturan::get('status_legal_lahan') ?? '—',
            ],
        ]);
    }
}