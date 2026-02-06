<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Surat;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        $totalSurat = Surat::where('user_id', $user->id)->count();
        $suratProses = Surat::where('user_id', $user->id)
            ->where('status', 'proses')
            ->count();
        $suratSelesai = Surat::where('user_id', $user->id)
            ->where('status', 'selesai')
            ->count();
        $suratDitolak = Surat::where('user_id', $user->id)
            ->where('status', 'ditolak')
            ->count();
            
        $suratTerbaru = Surat::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalSurat',
            'suratProses',
            'suratSelesai',
            'suratDitolak',
            'suratTerbaru'
        ));
    }
}