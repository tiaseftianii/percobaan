<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LayananController extends Controller
{
    public function index()
    {
        $layanan = [
            [
                'id' => 1,
                'nama' => 'Surat Izin Usaha',
                'deskripsi' => 'Pembuatan Surat Izin Usaha',
                'icon' => 'fas fa-id-card'
            ],
            [
                'id' => 2,
                'nama' => 'Surat Keterangan Tidak Mampu',
                'deskripsi' => 'Pembuatan dan perpanjangan KTP-EL',
                'icon' => 'fas fa-address-card'
            ],
            [
                'id' => 5,
                'nama' => 'Surat Pindah',
                'deskripsi' => 'Pengurusan surat pindah domisili',
                'icon' => 'fas fa-truck-moving'
            ],
        ];

        return view('layanan.index', compact('layanan'));
    }

    public function show($id)
    {
        $layananList = $this->index()->getData()['layanan'];
        $layanan = collect($layananList)->firstWhere('id', $id);

        if (!$layanan) {
            abort(404);
        }

        return view('layanan.show', compact('layanan'));
    }
}