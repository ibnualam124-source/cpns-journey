<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserDocument extends Model
{
    public const STATUSES = ['todo' => ['Belum', 'secondary'], 'proses' => ['Diproses', 'warning'], 'siap' => ['Siap', 'success']];

    /** Checklist awal (panduan umum; syarat resmi mengikuti pengumuman formasi). */
    public const DEFAULTS = [
        ['Akun SSCASN (sscasn.bkn.go.id) aktif', 'ALL'],
        ['e-KTP / KTP (scan jelas)', 'ALL'],
        ['Kartu Keluarga', 'ALL'],
        ['Ijazah terakhir', 'ALL'],
        ['Transkrip nilai', 'ALL'],
        ['Pas foto terbaru', 'ALL'],
        ['Swafoto dengan KTP', 'ALL'],
        ['Surat lamaran', 'ALL'],
        ['Surat pernyataan sesuai format panitia', 'ALL'],
        ['SKCK', 'ALL'],
        ['Surat keterangan sehat', 'ALL'],
        ['NPWP (bila diminta)', 'ALL'],
        ['Domisili / KTP DKI (bila disyaratkan formasi DKI)', 'DKI'],
        ['Dokumen khusus formasi pusat (sertifikat/STR bila disyaratkan)', 'PUSAT'],
    ];

    protected $fillable = ['user_id', 'name', 'scope', 'status', 'expires_at', 'notes', 'file_path', 'file_name', 'sort'];

    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }
}
