@extends('layouts.main')

@section('title', 'Dashboard')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endsection

@section('content')
<div class="dashboard-header">
    <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
    <p>Selamat datang, {{ auth()->user()->nama }}!</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon total">
            <i class="fas fa-file-alt"></i>
        </div>
        <div class="stat-info">
            <h3>{{ $totalSurat }}</h3>
            <p>Total Surat</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-card proses">
            <i class="fas fa-spinner"></i>
        </div>
        <div class="stat-info">
            <h3>{{ $suratProses }}</h3>
            <p>Dalam Proses</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-card selesai">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <h3>{{ $suratSelesai }}</h3>
            <p>Selesai</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-card ditolak">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-info">
            <h3>{{ $suratDitolak }}</h3>
            <p>Ditolak</p>
        </div>
    </div>
</div>

<div class="quick-actions">
    <h3><i class="fas fa-bolt"></i> Aksi Cepat</h3>
    <div class="actions-grid">
        <a href="{{ route('surat.create') }}" class="action-btn">
            <i class="fas fa-plus-circle"></i>
            <span>Ajukan Surat Baru</span>
        </a>
        <a href="{{ route('surat.index') }}" class="action-btn">
            <i class="fas fa-list"></i>
            <span>Lihat Surat Saya</span>
        </a>
        <a href="{{ route('layanan.index') }}" class="action-btn">
            <i class="fas fa-concierge-bell"></i>
            <span>Layanan Desa</span>
        </a>
        <a href="{{ route('profile') }}" class="action-btn">
            <i class="fas fa-user-edit"></i>
            <span>Edit Profil</span>
        </a>
    </div>
</div>

<div class="recent-surat">
    <h3><i class="fas fa-history"></i> Surat Terbaru</h3>
    @if($suratTerbaru->count() > 0)
        <div class="table-responsive">
            <table class="surat-table">
                <thead>
                    <tr>
                        <th>Jenis Surat</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($suratTerbaru as $item)
                    <tr>
                        <td>{{ Surat::getJenisSuratOptions()[$item->jenis_surat] ?? $item->jenis_surat }}</td>
                        <td>{{ $item->tanggal_pengajuan->format('d/m/Y') }}</td>
                        <td>
                            <span class="status-badge status-{{ $item->status }}">
                                {{ ucfirst($item->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('surat.show', $item->id) }}" class="btn-view">
                                <i class="fas fa-eye"></i> Lihat
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="no-data">Belum ada pengajuan surat.</p>
    @endif
</div>

<div class="announcements">
    <h3><i class="fas fa-bullhorn"></i> Pengumuman</h3>
    <div class="announcement-card">
        <h4>Pelayanan Administrasi Hari Libur</h4>
        <p>Pelayanan administrasi tetap beroperasi pada hari Sabtu pukul 08.00 - 12.00 WIB.</p>
        <span class="announcement-date"><i class="far fa-calendar"></i> 1 Januari 2024</span>
    </div>
    <div class="announcement-card">
        <h4>Persyaratan Pembuatan Surat</h4>
        <p>Bawa fotocopy KK, Akte Kelahiran, dan Surat Pengantar RT/RW untuk pembuatan KTP-EL.</p>
        <span class="announcement-date"><i class="far fa-calendar"></i> 15 Desember 2023</span>
    </div>
</div>
@endsection