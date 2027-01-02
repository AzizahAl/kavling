<?php

namespace App\Http\Controllers;

use App\Models\Agen;
use App\Models\Kavling;
use App\Models\Konsumen;
use App\Models\Pembayaran;
use App\Models\TransaksiPenjualan;
use App\Services\AngsuranService;
use App\Services\HargaService;
use App\Services\Penomoran;
use App\Services\Pengaturan;
use App\Services\TransaksiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransaksiPenjualanController extends Controller
{
    public function __construct(private TransaksiService $svc) {}

    public function index(Request $request)
    {
        $milik = $this->agenLogin();
        // Filter selain status: dipakai tabel dan kartu ringkasan. Akun agen hanya melihat transaksinya sendiri.
        $filter = fn ($q) => $q
            ->when($milik, fn ($q) => $q->where('agen_id', $milik))
            ->when($request->filled('cari'), fn ($q) => $q->where(fn ($w) => $w
                ->where('kode_transaksi', 'like', "%{$request->cari}%")
                ->orWhereHas('konsumen', fn ($k) => $k->where('nama_lengkap', 'like', "%{$request->cari}%")->orWhere('id_konsumen', 'like', "%{$request->cari}%"))
                ->orWhereHas('kavling', fn ($k) => $k->where('kode_kavling', 'like', "%{$request->cari}%"))))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis_pembayaran', $request->jenis))
            ->when($request->filled('agen'), fn ($q) => $q->where('agen_id', $request->agen))
            ->when(preg_match('/^\d{4}-\d{2}$/', (string) $request->periode), fn ($q) => $q
                ->whereYear('tanggal', substr($request->periode, 0, 4))->whereMonth('tanggal', substr($request->periode, 5, 2)));

        // Daftar utama = transaksi yang sudah menghasilkan penerimaan (+ batal). "Menunggu Pembayaran" tampil terpisah,
        // kecuali status Menunggu dipilih.
        $transaksis = $filter(TransaksiPenjualan::with(['konsumen', 'kavling', 'agen'])->denganRingkasan())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->status !== 'menunggu', fn ($q) => $q->where('status', '!=', 'menunggu'))
            ->latest('tanggal')->latest('id')
            ->paginate(15)->withQueryString();

        $menunggu = $request->filled('status') ? collect() : $filter(TransaksiPenjualan::menunggu()->with(['konsumen', 'kavling', 'agen']))->orderBy('batas_tahan')->get();

        // Angka penjualan hanya dari transaksi yang sudah menerima uang (bukan menunggu, bukan batal)
        $r = $this->svc->ringkasan($filter(TransaksiPenjualan::berjalan()));
        $perStatus = $r['per_status'];

        $stats = [
            'aktif'      => $r['jumlah'],
            'reservasi'  => (int) ($perStatus['reservasi'] ?? 0),
            'booking'    => (int) ($perStatus['booking'] ?? 0),
            'dp'         => (int) ($perStatus['dp'] ?? 0) + (int) ($perStatus['angsuran'] ?? 0),
            'lunas'      => (int) ($perStatus['lunas'] ?? 0),
            'nilai_jual' => $r['nilai_jual'],
            'terbayar'   => $r['terbayar'],
            'piutang'    => $r['sisa'],
        ];

        return view('transaksi-penjualan.index', [
            'transaksis' => $transaksis,
            'menunggu'   => $menunggu,
            'stats'      => $stats,
            'agens'      => Agen::orderBy('nama_agen')->when($milik, fn ($q) => $q->whereKey($milik))->pluck('nama_agen', 'id'),
        ]);
    }

    public function create(Request $request, HargaService $harga, AngsuranService $angsuran)
    {
        return view('transaksi-penjualan.form', $this->dataForm($harga) + [
            'transaksi' => null,
            'pilihKavling' => $request->integer('kavling') ?: null,
            'pilihKonsumen' => $request->filled('konsumen') ? Konsumen::find($request->konsumen) : null,
            'transaksiKonsumen' => $this->transaksiKonsumen($angsuran),
        ]);
    }

    public function store(Request $request)
    {
        // Konsumen yang sudah punya transaksi berjalan: hanya mencatat pembayaran, tidak membuat transaksi baru
        if ($request->filled('transaksi_id')) {
            return $this->bayarTransaksiLama($request);
        }

        $baru = $request->input('konsumen_mode') === 'baru';

        $aturan = $this->aturan() + [
            'konsumen_mode'  => ['required', 'in:lama,baru'],
            'kavling_id'     => ['required', 'exists:kavlings,id'],
            'konsumen_id'    => [Rule::requiredIf(! $baru), 'nullable', 'exists:konsumens,id'],
            'bayar_jenis'    => ['nullable', Rule::in(array_keys(Pembayaran::JENIS))],
            'bayar_nominal'  => ['nullable', 'numeric', 'min:0'],
            'bayar_metode'   => ['nullable', Rule::in(array_keys(Pembayaran::METODE_KONSUMEN))],
            'bayar_nama_penyetor'     => ['nullable', 'string', 'max:100'],
            'bayar_bank_penyetor'     => ['nullable', Rule::in(\App\Support\Bank::DAFTAR)],
            'bayar_rekening_penyetor' => ['nullable', 'string', 'max:40'],
            'bayar_no_bukti' => ['nullable', 'string', 'max:100'],
        ];
        if ($baru) {
            $aturan += KonsumenController::aturan(null, 'konsumen_');
        }

        $data = $request->validate($aturan, [
            'konsumen_id.required' => 'Pilih konsumen, atau isi data konsumen baru.',
            'konsumen_nik.unique'  => 'NIK ini sudah terdaftar. Pilih dari konsumen lama.',
        ], $this->atribut());
        // Transaksi yang dibuat akun agen selalu atas nama agen itu
        if ($milik = $this->agenLogin()) {
            $data['agen_id'] = $milik;
        }

        $t = DB::transaction(function () use ($data, $baru) {
            if ($baru) {
                $k = Konsumen::create(collect($data)->filter(fn ($v, $key) => str_starts_with($key, 'konsumen_') && $key !== 'konsumen_mode' && $key !== 'konsumen_id')
                    ->mapWithKeys(fn ($v, $key) => [substr($key, 9) => $v])->all() + [
                        'id_konsumen' => Penomoran::berikut('konsumens', 'id_konsumen', Pengaturan::get('prefix_konsumen', 'CUS')),
                    ]);
                $data['konsumen_id'] = $k->id;
            }

            $bayar = ! empty($data['bayar_nominal']) ? [
                'jenis'    => $data['bayar_jenis'] ?? 'reservasi',
                'nominal'  => $data['bayar_nominal'],
                'metode'   => $data['bayar_metode'] ?? 'transfer',
                'no_bukti' => $data['bayar_no_bukti'] ?? null,
                'nama_penyetor'     => $data['bayar_nama_penyetor'] ?? null,
                'bank_penyetor'     => $data['bayar_bank_penyetor'] ?? null,
                'rekening_penyetor' => $data['bayar_rekening_penyetor'] ?? null,
            ] : null;

            return $this->svc->buat($data, $bayar, auth()->id());
        });

        return redirect()->route('transaksi-penjualan.show', $t)
            ->with('success', "Transaksi {$t->kode_transaksi} untuk kavling {$t->kavling->kode_kavling} berhasil dibuat.");
    }

    public function show(TransaksiPenjualan $transaksi, AngsuranService $angsuran)
    {
        $this->pastikanMilik($transaksi->agen_id);
        $transaksi->load(['konsumen', 'kavling', 'agen', 'tahap', 'checklist', 'pembuat', 'kasRefunds', 'pembatalan.pembuat', 'pembatalan.kas',
            'riwayats.user', 'pembayarans' => fn ($q) => $q->with('kas')]);

        return view('transaksi-penjualan.show', [
            't'        => $transaksi,
            'angsuran' => $angsuran->ringkasan($transaksi),
            'cicilan'  => $angsuran->cicilanPerBulan($transaksi),
            'refund'   => $transaksi->isBatal() ? null : $this->svc->rincianPembatalan($transaksi),
            'potonganBooking' => (float) Pengaturan::get('potongan_booking', 0),
        ]);
    }

    public function edit(TransaksiPenjualan $transaksi, HargaService $harga)
    {
        if ($transaksi->isBatal()) {
            return redirect()->route('transaksi-penjualan.show', $transaksi)->with('error', 'Transaksi yang sudah dibatalkan tidak bisa diubah.');
        }
        $transaksi->load('kavling', 'konsumen');

        return view('transaksi-penjualan.form', $this->dataForm($harga) + [
            'transaksi' => $transaksi, 'pilihKavling' => $transaksi->kavling_id, 'pilihKonsumen' => $transaksi->konsumen,
        ]);
    }

    public function update(Request $request, TransaksiPenjualan $transaksi)
    {
        $data = $request->validate($this->aturan() + ['konsumen_id' => ['required', 'exists:konsumens,id']], [], $this->atribut());
        $this->svc->ubah($transaksi, $data);

        return redirect()->route('transaksi-penjualan.show', $transaksi)->with('success', 'Transaksi berhasil diperbarui. Jadwal angsuran disusun ulang.');
    }

    public function batal(Request $request, TransaksiPenjualan $transaksi)
    {
        $data = $request->validate([
            'tanggal_batal'   => ['required', 'date', 'after_or_equal:' . $transaksi->tanggal->toDateString(), 'before_or_equal:today'],
            'alasan'          => ['required', 'string', 'max:1000'],
            'pokok_potongan'  => ['nullable', 'numeric', 'min:0'],
            'dasar_ketentuan' => ['nullable', 'string', 'max:1000'],
        ], [], ['pokok_potongan' => 'potongan DP & angsuran', 'dasar_ketentuan' => 'dasar ketentuan']);

        $t = $this->svc->batal($transaksi, [
            'tanggal'         => $data['tanggal_batal'],
            'alasan'          => $data['alasan'],
            'pokok_potongan'  => (float) ($data['pokok_potongan'] ?? 0),
            'dasar_ketentuan' => $data['dasar_ketentuan'] ?? null,
        ]);
        $total = (float) $t->pembatalan()->value('total_refund');

        return redirect()->route('transaksi-penjualan.show', $transaksi)
            ->with('success', "Transaksi {$transaksi->kode_transaksi} dibatalkan. Kavling tersedia lagi" . ($total > 0 ? '; pengembalian ' . rupiah($total) . ' tercatat sebagai kas keluar.' : '.'));
    }

    // ------------------------------------------------------------------

    private function bayarTransaksiLama(Request $request)
    {
        $data = $request->validate([
            'transaksi_id'   => ['required', 'exists:transaksi_penjualans,id'],
            'konsumen_id'    => ['required', 'exists:konsumens,id'],
            'bayar_tanggal'  => ['required', 'date', 'before_or_equal:today'],
            'bayar_jenis'    => ['required', Rule::in(array_keys(Pembayaran::JENIS))],
            'bayar_nominal'  => ['required', 'numeric', 'min:1'],
            'bayar_metode'   => ['required', Rule::in(array_keys(Pembayaran::METODE_KONSUMEN))],
            'bayar_nama_penyetor'     => ['nullable', 'string', 'max:100'],
            'bayar_bank_penyetor'     => ['nullable', Rule::in(\App\Support\Bank::DAFTAR)],
            'bayar_rekening_penyetor' => ['nullable', 'string', 'max:40'],
            'bayar_no_bukti' => ['nullable', 'string', 'max:100'],
            'catatan'        => ['nullable', 'string', 'max:500'],
        ], [], [
            'bayar_tanggal' => 'tanggal bayar', 'bayar_jenis' => 'jenis', 'bayar_nominal' => 'nominal', 'bayar_metode' => 'metode',
        ]);

        $t = TransaksiPenjualan::where('konsumen_id', $data['konsumen_id'])->findOrFail($data['transaksi_id']);
        $this->pastikanMilik($t->agen_id);

        // Pembayaran tunai tidak menyimpan data penyetor (sama dengan halaman detail transaksi)
        $tunai = $data['bayar_metode'] === 'tunai';

        $p = $this->svc->catatPembayaran($t, [
            'tanggal'  => $data['bayar_tanggal'],
            'jenis'    => $data['bayar_jenis'],
            'nominal'  => $data['bayar_nominal'],
            'metode'   => $data['bayar_metode'],
            'nama_penyetor'     => $tunai ? null : ($data['bayar_nama_penyetor'] ?? null),
            'bank_penyetor'     => $tunai ? null : ($data['bayar_bank_penyetor'] ?? null),
            'rekening_penyetor' => $tunai ? null : ($data['bayar_rekening_penyetor'] ?? null),
            'no_bukti'          => $tunai ? null : ($data['bayar_no_bukti'] ?? null),
            'catatan'  => $data['catatan'] ?? null,
        ], auth()->id(), 'bayar_');

        return redirect()->route('transaksi-penjualan.show', $t)
            ->with('success', "Pembayaran {$p->label_jenis} " . rupiah($p->nominal) . " tercatat ({$p->kode}) dan masuk ke Kas Proyek.");
    }

    /** Transaksi yang masih bisa dibayar (belum lunas / batal), dikelompokkan per konsumen. */
    private function transaksiKonsumen(AngsuranService $angsuran)
    {
        return TransaksiPenjualan::with(['kavling', 'agen', 'pembayarans', 'jadwalAngsurans'])
            ->whereNotIn('status', ['batal', 'lunas'])
            ->when($this->agenLogin(), fn ($q, $id) => $q->where('agen_id', $id))
            ->orderBy('tanggal')->orderBy('id')->get()
            ->map(function (TransaksiPenjualan $t) use ($angsuran) {
                $sisa = $t->sisa();
                $saran = [
                    'reservasi' => max(0, (float) $t->biaya_reservasi - $t->terbayarJenis('reservasi')),
                    'booking'   => max(0, (float) $t->biaya_booking - $t->terbayarJenis('booking')),
                    'dp'        => max(0, min((float) $t->nominal_dp - $t->terbayarJenis('dp'), $sisa)),
                    'angsuran'  => (float) ($angsuran->ringkasan($t)['berikutnya']->sisa ?? 0),
                    'pelunasan' => $sisa,
                ];

                // Saran jenis: lanjut dari tahap terjauh yang sudah dibayar (tahap yang dilewati tidak disarankan lagi)
                $tahap = ['reservasi', 'booking', 'dp'];
                if ($t->terbayarJenis('angsuran') + $t->terbayarJenis('pelunasan') > 0) {
                    $sisaTahap = [];
                } else {
                    $mulai = 0;
                    foreach ($tahap as $i => $j) {
                        if ($t->terbayarJenis($j) > 0) $mulai = $i;
                    }
                    $sisaTahap = array_slice($tahap, $mulai);
                }
                $jenisAwal = collect($sisaTahap)->first(fn ($j) => $saran[$j] > 0)
                    ?? ($t->isAngsuran() ? 'angsuran' : 'pelunasan');

                return [
                    'id' => $t->id, 'konsumen_id' => $t->konsumen_id, 'kode' => $t->kode_transaksi,
                    'status' => $t->label_status, 'jenis' => $t->jenis_pembayaran, 'tenor' => $t->tenor,
                    'dp' => (float) $t->nominal_dp, 'tanggal' => $t->tanggal->toDateString(),
                    'agen' => $t->agen?->nama_agen ?? 'Tanpa agen',
                    'terbayar' => $t->pokokTerbayar(), 'sisa' => $sisa, 'saran' => $saran,
                    'jenisAwal' => $jenisAwal,
                    'kavling' => [
                        'id' => $t->kavling_id, 'kode' => $t->kavling->kode_kavling, 'tipe' => $t->kavling->tipe,
                        'luas' => (float) $t->luas, 'harga_m2' => (float) $t->harga_per_m2, 'harga' => (float) $t->nilai_jual,
                    ],
                ];
            })
            ->groupBy('konsumen_id');
    }

    private function aturan(): array
    {
        return [
            'tanggal'          => ['required', 'date', 'before_or_equal:today'],
            'agen_id'          => ['nullable', 'exists:agens,id'],
            'jenis_pembayaran' => ['required', 'in:cash,angsuran'],
            'tenor'            => ['nullable', 'required_if:jenis_pembayaran,angsuran', 'integer', 'min:1', 'max:' . Pengaturan::get('tenor_maksimal', 18)],
            'nominal_dp'       => ['nullable', 'numeric', 'min:0'],
            'catatan'          => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function atribut(): array
    {
        return [
            'konsumen_nama_lengkap' => 'nama lengkap', 'konsumen_nik' => 'NIK', 'konsumen_no_hp' => 'nomor HP',
            'konsumen_alamat' => 'alamat', 'konsumen_email' => 'email', 'bayar_nominal' => 'nominal pembayaran awal',
            'tanggal' => 'tanggal transaksi',
        ];
    }

    private function dataForm(HargaService $harga): array
    {
        $hargaM2 = $harga->hargaAktif();

        return [
            'kavlings' => Kavling::where('status', 'tersedia')->orderBy('blok')->orderByRaw('CAST(SUBSTRING(`no`, 2) AS UNSIGNED)')->get()
                ->map(fn ($k) => [
                    'id' => $k->id, 'kode' => $k->kode_kavling, 'tipe' => $k->tipe, 'ukuran' => $k->ukuran,
                    'luas' => (float) $k->luas, 'harga_m2' => $hargaM2, 'harga' => $k->luas ? round($k->luas * $hargaM2) : null,
                ]),
            'agens'   => Agen::orderBy('nama_agen')->when($this->agenLogin(), fn ($q, $id) => $q->whereKey($id))->pluck('nama_agen', 'id'),
            'aturan'  => [
                'biaya_reservasi' => Pengaturan::get('biaya_reservasi', 0),
                'biaya_booking'   => Pengaturan::get('biaya_booking', 0),
                'dp_min'          => Pengaturan::get('dp_minimal_persen', 0),
                'dp_anjuran'      => Pengaturan::get('dp_anjuran_persen', 0),
                'tenor_maks'      => Pengaturan::get('tenor_maksimal', 18),
            ],
            'tahapAktif' => $harga->tahapAktif(),
        ];
    }
}