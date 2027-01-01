<?php

namespace App\Services;

use App\Models\Agen;
use App\Models\AlokasiKas;
use App\Models\KasTransaksi;
use App\Models\Kavling;
use App\Models\Pembayaran;
use App\Models\Rab;
use App\Models\TransaksiPenjualan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Semua angka menu Buat Laporan. Hasilnya array biasa (angka & teks) supaya bisa disimpan ke Arsip.
 *
 *  - Penjualan        : transaksi bertanggal dalam periode, tidak termasuk batal & menunggu.
 *  - Pembayaran       : seluruh uang yang diterima dalam periode (tanggal bayar).
 *  - Piutang          : posisi per akhir periode (nilai jual − pokok terbayar sampai tanggal itu).
 *  - Kavling & status : kondisi SAAT INI (riwayat status per tanggal tidak dihitung).
 *  - RAB              : item dengan periode (bulan) dalam rentang; realisasi = yang sudah masuk Kas Proyek.
 *  - Alokasi          : rencana = alokasi dari uang konsumen (sesudah refund/batal); realisasi = kas keluar per pos.
 */
class LaporanService
{
    public function __construct(private AngsuranService $angsuran) {}

    public function susun(Carbon $mulai, Carbon $akhir): array
    {
        $rentang = [$mulai->toDateString(), $akhir->toDateString()];

        $penjualanModel = TransaksiPenjualan::berjalan()->with(['konsumen', 'kavling', 'agen'])
            ->whereBetween('tanggal', $rentang)->orderBy('tanggal')->orderBy('id')->get();
        $pembayaran = Pembayaran::whereBetween('tanggal', $rentang)->get();

        $penjualan = $this->penjualan($penjualanModel, $mulai, $akhir);
        $piutang = $this->piutang($mulai, $akhir, $pembayaran);

        return [
            'ringkasan' => [
                'unit_terjual'    => $penjualanModel->unique('kavling_id')->count(),
                'nilai_transaksi' => $penjualan['total'],
                'pembayaran'      => (float) $pembayaran->sum('nominal'),
                'piutang'         => $piutang['sisa'],
            ],
            'penjualan' => $penjualan,
            'kavling'   => $this->kavling(),
            'agen'      => $this->agen($penjualanModel),
            'piutang'   => $piutang,
            'kas'       => $this->kas($mulai, $akhir),
            'rab'       => $this->rab($mulai, $akhir),
            'alokasi'   => $this->alokasi($mulai, $akhir),
        ];
    }

    private function penjualan(Collection $data, Carbon $mulai, Carbon $akhir): array
    {
        // Tren 12 bulan pada tahun laporan; bulan terakhir periode disorot
        $setahun = TransaksiPenjualan::berjalan()
            ->whereBetween('tanggal', [$mulai->copy()->startOfYear()->toDateString(), $mulai->copy()->endOfYear()->toDateString()])
            ->get(['tanggal', 'nilai_jual'])->groupBy(fn ($t) => (int) $t->tanggal->format('n'));

        $tren = collect(range(1, 12))->map(fn ($b) => [
            'label' => tanggal(Carbon::create($mulai->year, $b, 1), 'M'),
            'unit'  => ($setahun[$b] ?? collect())->count(),
            'nilai' => (float) ($setahun[$b] ?? collect())->sum('nilai_jual'),
            'sorot' => $b === $akhir->month,
        ])->all();

        // Rekap status: semua transaksi berjalan sampai akhir periode
        $semua = TransaksiPenjualan::berjalan()->where('tanggal', '<=', $akhir->toDateString())->get(['status', 'nilai_jual']);
        $rekap = collect([
            ['Lunas', ['lunas'], '#00701c'],
            ['Cicilan / DP', ['dp', 'angsuran'], '#c9a227'],
            ['Booking', ['booking'], '#6f7668'],
            ['Reservasi', ['reservasi'], '#1d4ed8'],
        ])->map(function ($r) use ($semua) {
            [$label, $status, $warna] = $r;
            $g = $semua->whereIn('status', $status);

            return [
                'label'  => $label,
                'warna'  => $warna,
                'unit'   => $g->count(),
                'persen' => $semua->count() ? round($g->count() / $semua->count() * 100, 1) : 0,
                'nilai'  => (float) $g->sum('nilai_jual'),
            ];
        })->all();

        $total = (float) $data->sum('nilai_jual');

        return [
            'jumlah'        => $data->count(),
            'total'         => $total,
            'rata'          => $data->count() ? round($total / $data->count()) : 0,
            'tren'          => $tren,
            'rekap'         => $rekap,
            'rekap_unit'    => $semua->count(),
            'rata_kavling'  => $semua->count() ? round((float) $semua->sum('nilai_jual') / $semua->count()) : 0,
            'baris'         => $data->map(fn ($t) => [
                'kode'     => $t->kode_transaksi,
                'tanggal'  => $t->tanggal->toDateString(),
                'konsumen' => $t->konsumen?->nama_lengkap,
                'kavling'  => $t->kavling?->kode_kavling,
                'agen'     => $t->agen?->nama_agen,
                'nilai'    => (float) $t->nilai_jual,
                'status'   => $t->status,
            ])->values()->all(),
        ];
    }

    private function kavling(): array
    {
        $data = Kavling::with('transaksiAktif')->orderBy('blok')->orderBy('no')->get();
        $hitung = fn (array $status) => $data->whereIn('status', $status)->count();

        return [
            'total'    => $data->count(),
            'tersedia' => $hitung(['tersedia']),
            'booking'  => $hitung(['reservasi', 'booking']),
            'dp'       => $hitung(['dp']),
            'terjual'  => $hitung(['lunas', 'terjual']),
            'baris'    => $data->map(fn ($k) => [
                'blok'   => $k->blok,
                'kode'   => $k->kode_kavling,
                'tipe'   => $k->tipe,
                'ukuran' => $k->ukuran,
                'luas'   => $k->luas === null ? null : (float) $k->luas,
                'harga'  => (float) ($k->transaksiAktif?->nilai_jual ?? $k->harga_jual),
                'status' => $k->status,
            ])->values()->all(),
        ];
    }

    private function agen(Collection $penjualan): array
    {
        // Transaksi tanpa agen tetap ditampilkan supaya totalnya sama dengan laporan penjualan
        $baris = $penjualan->groupBy(fn ($t) => $t->agen_id ?? 0)->map(fn ($g) => [
            'nama'   => $g->first()->agen?->nama_agen ?? 'Tanpa agen',
            'jumlah' => $g->count(),
            'unit'   => $g->unique('kavling_id')->count(),
            'nilai'  => (float) $g->sum('nilai_jual'),
        ])->sortByDesc('nilai')->values();

        return [
            'jumlah_agen' => Agen::count(),
            'transaksi'   => $penjualan->count(),
            'nilai'       => (float) $penjualan->sum('nilai_jual'),
            'maks'        => (float) $baris->max('nilai'),
            'baris'       => $baris->all(),
        ];
    }

    private function piutang(Carbon $mulai, Carbon $akhir, Collection $pembayaranPeriode): array
    {
        $batas = $akhir->toDateString();
        // Untuk periode berjalan, "telat" dihitung terhadap hari ini, bukan tanggal yang belum terjadi
        $acuan = $akhir->copy()->addDay()->startOfDay()->min(today());

        $data = TransaksiPenjualan::with(['konsumen', 'pembayarans', 'jadwalAngsurans'])
            ->where('tanggal', '<=', $batas)
            ->where('status', '!=', 'menunggu')
            ->where(fn ($q) => $q->where('status', '!=', 'batal')->orWhere('tanggal_batal', '>', $batas))
            ->orderBy('tanggal')->orderBy('id')->get();

        $jatuhTempo = 0;
        $terlambat = 0;
        $baris = [];

        foreach ($data as $t) {
            $t->setRelation('pembayarans', $t->pembayarans->filter(fn ($p) => $p->tanggal->toDateString() <= $batas)->values());
            $jadwal = $this->angsuran->statusJadwal($t, $acuan);

            $jatuhTempo += $jadwal->filter(fn ($j) => $j->jatuh_tempo->between($mulai, $akhir))->count();
            $telat = $jadwal->where('status', 'terlambat')->count();
            $terlambat += $telat;

            if ($t->sisa() <= 0) {
                continue;
            }
            $berikut = $jadwal->first(fn ($j) => $j->sisa > 0);

            $baris[] = [
                'konsumen'    => $t->konsumen?->nama_lengkap,
                'kode'        => $t->kode_transaksi,
                'kewajiban'   => (float) $t->nilai_jual,
                'diterima'    => $t->pokokTerbayar(),
                'sisa'        => $t->sisa(),
                'jatuh_tempo' => $berikut?->jatuh_tempo->toDateString(),
                'status'      => $telat ? 'Terlambat'
                    : ($berikut && $berikut->jatuh_tempo->lte($acuan->copy()->addDays(7)) ? 'Jatuh Tempo' : 'Lancar'),
            ];
        }

        return [
            'angsuran'    => (float) $pembayaranPeriode->whereIn('jenis', ['angsuran', 'pelunasan'])->sum('nominal'),
            'sisa'        => (float) array_sum(array_column($baris, 'sisa')),
            'jatuh_tempo' => $jatuhTempo,
            'terlambat'   => $terlambat,
            'baris'       => $baris,
        ];
    }

    private function kas(Carbon $mulai, Carbon $akhir): array
    {
        $data = KasTransaksi::whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal')->orderBy('id')->get();

        return [
            'masuk'  => (float) $data->where('jenis', 'masuk')->sum('nominal'),
            'keluar' => (float) $data->where('jenis', 'keluar')->sum('nominal'),
            // Saldo buku kas sejak awal sampai akhir periode
            'saldo'  => (float) KasTransaksi::where('tanggal', '<=', $akhir->toDateString())
                ->selectRaw("COALESCE(SUM(CASE WHEN jenis='masuk' THEN nominal ELSE -nominal END),0) s")->value('s'),
            'baris'  => $data->map(fn ($k) => [
                'tanggal'  => $k->tanggal->toDateString(),
                'jenis'    => $k->jenis,
                'kategori' => $k->kategori,
                'uraian'   => $k->uraian,
                'nominal'  => (float) $k->nominal,
            ])->values()->all(),
        ];
    }

    private function rab(Carbon $mulai, Carbon $akhir): array
    {
        $rabs = Rab::whereBetween('periode', [$mulai->format('Y-m'), $akhir->format('Y-m')])->get();
        $realisasi = KasTransaksi::where('jenis', 'keluar')->whereIn('rab_id', $rabs->pluck('id'))
            ->selectRaw('rab_id, SUM(nominal) n')->groupBy('rab_id')->pluck('n', 'rab_id');

        $baris = $rabs->groupBy('kategori')->map(function ($g, $kategori) use ($realisasi) {
            $anggaran = (float) $g->sum('anggaran');
            $terpakai = (float) $g->sum(fn ($r) => $realisasi[$r->id] ?? 0);

            return [
                'kategori'  => $kategori,
                'anggaran'  => $anggaran,
                'realisasi' => $terpakai,
                'selisih'   => $anggaran - $terpakai,
                'persen'    => $anggaran > 0 ? round($terpakai / $anggaran * 100, 1) : 0,
            ];
        })->values();

        $anggaran = (float) $baris->sum('anggaran');
        $terpakai = (float) $baris->sum('realisasi');

        return [
            'anggaran'  => $anggaran,
            'realisasi' => $terpakai,
            'sisa'      => $anggaran - $terpakai,
            'persen'    => $anggaran > 0 ? round($terpakai / $anggaran * 100, 1) : 0,
            'baris'     => $baris->all(),
        ];
    }

    private function alokasi(Carbon $mulai, Carbon $akhir): array
    {
        $rentang = [$mulai->toDateString(), $akhir->toDateString()];

        // Alokasi menempel ke baris kas, atau ke data pembatalan (koreksi)
        $rencana = DB::table('alokasi_kas as a')
            ->leftJoin('kas_transaksis as k', 'k.id', '=', 'a.kas_transaksi_id')
            ->leftJoin('pembatalan_transaksis as pb', 'pb.id', '=', 'a.pembatalan_id')
            ->where(fn ($q) => $q->whereBetween('k.tanggal', $rentang)->orWhereBetween('pb.tanggal', $rentang))
            ->selectRaw('a.pos, SUM(a.nominal) n')->groupBy('a.pos')->pluck('n', 'pos');
        $realisasi = KasTransaksi::whereBetween('tanggal', $rentang)->where('jenis', 'keluar')->where('asal', '!=', 'refund')
            ->whereNotNull('pos')->selectRaw('pos, SUM(nominal) n')->groupBy('pos')->pluck('n', 'pos');

        $baris = collect(AlokasiKas::POS)->map(function ($label, $pos) use ($rencana, $realisasi) {
            $r = (float) ($rencana[$pos] ?? 0);
            $p = (float) ($realisasi[$pos] ?? 0);

            return ['label' => $label, 'rencana' => $r, 'realisasi' => $p, 'selisih' => $r - $p, 'persen' => $r > 0 ? round($p / $r * 100, 1) : 0];
        })->values();

        $r = (float) $baris->sum('rencana');
        $p = (float) $baris->sum('realisasi');

        return ['rencana' => $r, 'realisasi' => $p, 'selisih' => $r - $p, 'persen' => $r > 0 ? round($p / $r * 100, 1) : 0, 'baris' => $baris->all()];
    }
}