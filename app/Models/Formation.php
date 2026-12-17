<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Formation extends Model
{
    public const TRACKS = ['PUSAT' => 'Jalur Pusat', 'DKI' => 'Jalur DKI Jakarta', 'LAINNYA' => 'Lainnya'];

    public const STATUSES = [
        'incaran'   => ['Incaran', 'secondary'],
        'siap'      => ['Siap daftar', 'info'],
        'terdaftar' => ['Terdaftar', 'primary'],
        'lolos_adm' => ['Lolos administrasi', 'primary'],
        'skd'       => ['Tahap SKD', 'warning'],
        'skb'       => ['Tahap SKB', 'warning'],
        'lolos'     => ['Lolos akhir', 'success'],
        'gagal'     => ['Tidak lolos', 'danger'],
    ];

    protected $fillable = [
        'user_id', 'agency', 'position', 'track', 'education', 'location',
        'quota', 'target_score', 'deadline', 'status', 'url', 'notes',
    ];

    protected function casts(): array
    {
        return ['deadline' => 'date'];
    }
}
