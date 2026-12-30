<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    protected $fillable = ['jenis', 'tahun', 'bulan', 'triwulan', 'mulai', 'akhir', 'judul', 'data', 'dibuat_oleh'];
    protected $casts = ['mulai' => 'date', 'akhir' => 'date', 'data' => 'array'];
    public function pembuat(): BelongsTo { return $this->belongsTo(User::class, 'dibuat_oleh'); }
}
