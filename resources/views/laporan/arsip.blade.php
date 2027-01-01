@extends('layouts.app')
@section('title', 'Arsip Laporan')

@push('styles')
<style>
    .ars { color: #131b2e; }
    .ars h1 { font-size: 30px; font-weight: 700; line-height: 1.2; }
    .ars-sub { margin-top: 4px; font-size: 14px; color: #5b6275; }
    .ars-kotak { background: #fff; border: 1px solid #d5d9e4; border-radius: 8px; }
    .ars-total { display: inline-flex; align-items: center; gap: 16px; margin: 20px 0 24px; padding: 24px; }
    .ars-total i { display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 6px; background: #d5e8d8; }
    .ars-total small { display: block; font-size: 12px; font-weight: 600; color: #4a5165; }
    .ars-total b { font-size: 24px; }
    .ars svg { width: 16px; height: 16px; flex: none; }
    .ars-filter { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding: 24px; }
    .ars-cari { display: flex; align-items: center; gap: 10px; flex: 1 1 240px; max-width: 448px; padding: 0 14px; border: 1px solid #ccd2e0; border-radius: 6px; }
    .ars-cari input { width: 100%; padding: 11px 0; border: 0; outline: 0; font-size: 14px; background: transparent; box-shadow: none; }
    .ars-cari:focus-within { border-color: #1f3328; }
    .ars-kanan { display: flex; flex-wrap: wrap; gap: 12px; }
    .ars-kanan select { min-width: 140px; padding: 10px 36px 10px 12px; border: 1px solid #ccd2e0; border-radius: 6px; background-color: #fff; font-size: 14px; }
    .ars-reset { display: inline-flex; align-items: center; padding: 10px 16px; border: 1px solid #1f3328; border-radius: 6px; font-size: 14px; font-weight: 600; color: #1f3328; }
    .ars-gulir { overflow-x: auto; }
    .ars table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .ars th { padding: 14px 16px; background: #eef1fc; border-block: 1px solid #d5d9e4; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #4a5165; }
    .ars td { padding: 16px; border-bottom: 1px solid #e0e4ee; color: #4a5165; }
    .ars td.nama { max-width: 240px; font-weight: 700; color: #131b2e; }
    .ars td.nama a:hover { color: #00701c; text-decoration: underline; }
    .ars .tengah { text-align: center; }
    .ars-aksi { display: flex; justify-content: center; gap: 8px; }
    .ars-unduh { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 6px; background: #1f3328; color: #fff; font-size: 12px; font-weight: 600; }
    .ars-hapus { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: 1px solid #ccd2e0; border-radius: 6px; color: #c0161c; cursor: pointer; }
    .ars td.kosong { text-align: center; color: #8a90a0; }
    .ars-halaman { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 24px; font-size: 13px; color: #5b6275; }
    .ars-halaman a, .ars-halaman span.mati { padding: 6px 12px; border: 1px solid #ccd2e0; border-radius: 6px; font-weight: 600; }
    .ars-halaman span.mati { opacity: .4; }
</style>
@endpush

@section('content')
<div class="ars">
    <h1>Arsip Laporan</h1>
    <p class="ars-sub">Riwayat laporan proyek yang telah dibuat dan disimpan.</p>

    <div class="ars-kotak ars-total">
        <i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18v4H3zM5 8v12h14V8M12 11v6M9 14l3 3 3-3"/></svg></i>
        <div><small>Total Laporan di Arsip</small><b>{{ $total }} Laporan Tersimpan</b></div>
    </div>

    <div class="ars-kotak">
        <form method="GET" action="{{ route('laporan.arsip') }}" class="ars-filter">
            <label class="ars-cari">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4"/></svg>
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama laporan atau periode..." aria-label="Cari laporan">
            </label>
            <div class="ars-kanan">
                <select name="tahun" onchange="this.form.submit()" aria-label="Filter tahun">
                    <option value="">Semua Tahun</option>
                    @foreach ($tahunOpsi as $y)
                        <option value="{{ $y }}" @selected($tahun === (string) $y)>{{ $y }}</option>
                    @endforeach
                </select>
                <a href="{{ route('laporan.arsip') }}" class="ars-reset">Reset Filter</a>
            </div>
        </form>

        <div class="ars-gulir">
            <table>
                <thead><tr><th>Nomor</th><th>Nama Laporan</th><th>Jenis Laporan</th><th>Periode Laporan</th><th>Tanggal Dibuat</th><th class="tengah">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($laporans as $item)
                        <tr>
                            <td>{{ $laporans->firstItem() + $loop->index }}</td>
                            <td class="nama"><a href="{{ route('laporan.arsip.show', $item) }}" target="_blank" rel="noopener" title="Lihat laporan">{{ $item->nama_laporan }}</a></td>
                            <td>{{ $item->label_jenis }}</td>
                            <td>{{ $item->label_periode }}</td>
                            <td>{{ tanggal($item->created_at, 'd M Y') }}</td>
                            <td>
                                <div class="ars-aksi">
                                    <a href="{{ route('laporan.arsip.pdf', $item) }}" class="ars-unduh">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
                                        Unduh
                                    </a>
                                    <form method="POST" action="{{ route('laporan.arsip.destroy', $item) }}"
                                          data-confirm="{{ $item->nama_laporan }} akan dihapus dari arsip."
                                          data-confirm-title="Hapus laporan?" data-confirm-ok="Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ars-hapus" title="Hapus" aria-label="Hapus {{ $item->nama_laporan }}">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="kosong">{{ $total ? 'Tidak ada laporan yang cocok dengan filter.' : 'Belum ada laporan di arsip.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($laporans->hasPages())
            <div class="ars-halaman">
                <div>Menampilkan {{ $laporans->firstItem() }}–{{ $laporans->lastItem() }} dari {{ $laporans->total() }} laporan</div>
                <div style="display:flex;gap:8px">
                    @if ($laporans->onFirstPage()) <span class="mati">Sebelumnya</span> @else <a href="{{ $laporans->previousPageUrl() }}">Sebelumnya</a> @endif
                    @if ($laporans->hasMorePages()) <a href="{{ $laporans->nextPageUrl() }}">Berikutnya</a> @else <span class="mati">Berikutnya</span> @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection