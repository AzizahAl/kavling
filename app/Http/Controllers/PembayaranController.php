<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\TransaksiPenjualan;
use App\Services\DokumenService;
use App\Services\TransaksiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    public function __construct(private TransaksiService $svc) {}

    public function store(Request $request, TransaksiPenjualan $transaksi)
    {
        $this->pastikanMilik($transaksi->agen_id);
        $data = $this->siapkanData($request);
        $p = $this->svc->catatPembayaran($transaksi, $data, auth()->id());

        return redirect()->route('transaksi-penjualan.show', $transaksi)
            ->with('success', "Pembayaran {$p->label_jenis} " . rupiah($p->nominal) . " tercatat ({$p->kode}) dan masuk ke Kas Proyek.");
    }

    public function update(Request $request, TransaksiPenjualan $transaksi, Pembayaran $pembayaran)
    {
        $this->pastikanMilik($transaksi->agen_id);
        $lama = $pembayaran->bukti_path;
        $data = $this->siapkanData($request);
        $this->svc->ubahPembayaran($pembayaran, $data);

        if ($lama && ($data['bukti_path'] ?? $lama) !== $lama) {
            Storage::disk('local')->delete($lama);
        }

        return redirect()->route('transaksi-penjualan.show', $transaksi)->with('success', "Pembayaran {$pembayaran->kode} diperbarui.");
    }

    public function destroy(TransaksiPenjualan $transaksi, Pembayaran $pembayaran)
    {
        $this->pastikanMilik($transaksi->agen_id);
        $buktiPath = $pembayaran->bukti_path;
        $this->svc->hapusPembayaran($pembayaran);
        if ($buktiPath) Storage::disk('local')->delete($buktiPath);

        return redirect()->route('transaksi-penjualan.show', $transaksi)->with('success', "Pembayaran {$pembayaran->kode} dihapus beserta catatan kasnya.");
    }

    public function kwitansi(Pembayaran $pembayaran, DokumenService $dok)
    {
        $this->pastikanMilik($pembayaran->transaksi->agen_id);
        return view('dokumen.kwitansi', ['k' => $dok->kwitansi($pembayaran), 'p' => $pembayaran, 'pdf' => false]);
    }

    public function kwitansiUnduh(Pembayaran $pembayaran, DokumenService $dok)
    {
        $this->pastikanMilik($pembayaran->transaksi->agen_id);
        $k = $dok->kwitansi($pembayaran);

        return Pdf::loadView('dokumen.kwitansi', ['k' => $k, 'p' => $pembayaran, 'pdf' => true])
            ->setPaper('a4', 'portrait')
            ->download('Kwitansi-' . $pembayaran->kode . '-' . str($k['nama'])->slug() . '.pdf');
    }

    public function bukti(Pembayaran $pembayaran)
    {
        $pembayaran->loadMissing('transaksi');
        $this->pastikanMilik($pembayaran->transaksi->agen_id);
        abort_unless($pembayaran->bukti_path && Storage::disk('local')->exists($pembayaran->bukti_path), 404);

        return Storage::disk('local')->response($pembayaran->bukti_path, null, ['Content-Disposition' => 'inline']);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tanggal'  => ['required', 'date', 'before_or_equal:today'],
            'jenis'    => ['required', Rule::in(array_keys(Pembayaran::JENIS))],
            'nominal'  => ['required', 'numeric', 'min:1'],
            'metode'   => ['required', Rule::in(array_keys(Pembayaran::METODE_KONSUMEN))],
            'nama_penyetor'     => ['nullable', 'string', 'max:100'],
            'bank_penyetor'     => ['nullable', Rule::in(\App\Support\Bank::DAFTAR)],
            'rekening_penyetor' => ['nullable', 'string', 'max:40'],
            'no_bukti' => ['nullable', 'string', 'max:100'],
            'bukti_transfer' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'catatan'  => ['nullable', 'string', 'max:500'],
        ], [], ['tanggal' => 'tanggal bayar']);
    }

    private function siapkanData(Request $request): array
    {
        $data = $this->validasi($request);

        if ($data['metode'] === 'tunai') {
            return array_merge($data, [
                'nama_penyetor' => null, 'bank_penyetor' => null, 'rekening_penyetor' => null,
                'no_bukti' => null, 'bukti_path' => null,
            ]);
        }

        if ($request->hasFile('bukti_transfer')) {
            $data['bukti_path'] = $request->file('bukti_transfer')->store('bukti-pembayaran', 'local');
        }

        return $data;
    }
}
