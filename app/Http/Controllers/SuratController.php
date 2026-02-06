<?php

namespace App\Http\Controllers;

use App\Models\Surat;
use Illuminate\Http\Request;

class SuratController extends Controller
{
    public function index()
    {
        $surat = Surat::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);
            
        return view('surat.index', compact('surat'));
    }

    public function create()
    {
        $jenisSurat = Surat::getJenisSuratOptions();
        return view('surat.create', compact('jenisSurat'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis_surat' => 'required|string',
            'keterangan' => 'required|string',
        ]);

        $surat = new Surat();
        $surat->user_id = auth()->id();
        $surat->jenis_surat = $validated['jenis_surat'];
        $surat->keterangan = $validated['keterangan'];
        $surat->status = 'proses';
        $surat->tanggal_pengajuan = now();
        $surat->save();

        return redirect()->route('surat.index')
            ->with('success', 'Pengajuan surat berhasil dikirim.');
    }

    public function show($id)
    {
        $surat = Surat::where('user_id', auth()->id())
            ->findOrFail($id);
            
        return view('surat.show', compact('surat'));
    }
}