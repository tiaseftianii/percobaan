<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Surat extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'jenis_surat',
        'keterangan',
        'status',
        'tanggal_pengajuan',
        'tanggal_selesai',
        'file_surat',
        'catatan_admin'
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'datetime',
        'tanggal_selesai' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function getJenisSuratOptions()
    {
        return [
            'surat_izin_usaha' => 'Surat Izin Usaha',
            'surat_tidak_mampu' => 'Surat Keterangan Tidak Mampu',
            'surat_domisili' => 'Surat Keterangan Domisili',
        ];
    }
}