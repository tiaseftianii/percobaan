@extends('layouts.main')

@section('title', 'Detail Surat')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/surat.css') }}">
@endsection

@section('content')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator"><i class="fas fa-chevron-right"></i></span>
    <a href="{{ route('surat.index') }}"><i class="fas fa-envelope"></i> Surat</a>
    <span class="separator"><i class="fas fa-chevron-right"></i></span>
    <span><i class="fas fa-file-alt"></i> Detail Surat</span>
</div>

<div class="surat-detail-container">
    <div class="surat-header-info">
        <div class="surat-title">
            <h2>
                <i class="fas fa-file-alt"></i>
                {{ App\Models\Surat::getJenisSuratOptions()[$surat->jenis_surat] ?? $surat->jenis_surat }}
            </h2>
            <div class="surat-meta">
                <span><i class="fas fa-hashtag"></i> No: {{ $surat->nomor_surat ?? 'Belum ada nomor' }}</span>
                <span><i class="fas fa-calendar"></i> {{ $surat->tanggal_pengajuan->format('d/m/Y H:i') }}</span>
                @if($surat->tanggal_selesai)
                <span><i class="fas fa-check-circle"></i> Selesai: {{ $surat->tanggal_selesai->format('d/m/Y') }}</span>
                @endif
            </div>
        </div>
        <div class="surat-status-large status-{{ $surat->status }}">
            <i class="fas {{ $surat->status == 'selesai' ? 'fa-check-circle' : ($surat->status == 'proses' ? 'fa-spinner fa-pulse' : 'fa-times-circle') }}"></i>
            {{ ucfirst($surat->status) }}
        </div>
    </div>

    @if($surat->is_urgent)
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <div class="alert-content">
            <div class="alert-title">Penting!</div>
            <div class="alert-message">Surat ini ditandai sebagai urgent dan akan diprioritaskan.</div>
        </div>
    </div>
    @endif

    <div class="surat-info-grid">
        <div class="info-section">
            <h3><i class="fas fa-user"></i> Informasi Pemohon</h3>
            <div class="info-item">
                <span class="info-label">Nama Lengkap:</span>
                <span class="info-value">{{ $surat->user->nama }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">NIK:</span>
                <span class="info-value">{{ $surat->user->nik }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Alamat:</span>
                <span class="info-value">{{ $surat->user->alamat }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">No. Telepon:</span>
                <span class="info-value">{{ $surat->user->no_telepon }}</span>
            </div>
        </div>

        <div class="info-section">
            <h3><i class="fas fa-info-circle"></i> Informasi Surat</h3>
            <div class="info-item">
                <span class="info-label">Jenis Surat:</span>
                <span class="info-value">{{ App\Models\Surat::getJenisSuratOptions()[$surat->jenis_surat] ?? $surat->jenis_surat }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Tanggal Pengajuan:</span>
                <span class="info-value">{{ $surat->tanggal_pengajuan->format('d/m/Y H:i') }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Status:</span>
                <span class="info-value">
                    <span class="badge status-{{ $surat->status }}">
                        {{ ucfirst($surat->status) }}
                    </span>
                </span>
            </div>
            @if($surat->lama_proses_hari)
            <div class="info-item">
                <span class="info-label">Lama Proses:</span>
                <span class="info-value">{{ $surat->lama_proses_hari }} hari</span>
            </div>
            @endif
        </div>
    </div>

    <div class="keterangan-box">
        <h3><i class="fas fa-sticky-note"></i> Keterangan / Keperluan</h3>
        <div class="keterangan-content">{{ $surat->keterangan }}</div>
    </div>

    @if($surat->catatan_admin)
    <div class="catatan-admin-box">
        <h3><i class="fas fa-comment-alt"></i> Catatan dari Admin</h3>
        <div class="catatan-admin-content">{{ $surat->catatan_admin }}</div>
    </div>
    @endif

    @if($surat->file_surat)
    <div class="dokumen-section">
        <h3><i class="fas fa-paperclip"></i> Dokumen Surat</h3>
        <div class="dokumen-list">
            <div class="dokumen-item">
                <div class="dokumen-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="dokumen-info">
                    <h4>Surat {{ App\Models\Surat::getJenisSuratOptions()[$surat->jenis_surat] ?? $surat->jenis_surat }}</h4>
                    <div class="dokumen-meta">
                        <span>PDF Document</span>
                        <span>{{ round(filesize(public_path('storage/' . $surat->file_surat)) / 1024) }} KB</span>
                    </div>
                </div>
                <div class="dokumen-actions">
                    <a href="{{ asset('storage/' . $surat->file_surat) }}" class="btn-dokumen download" target="_blank" title="Download">
                        <i class="fas fa-download"></i>
                    </a>
                    <a href="{{ asset('storage/' . $surat->file_surat) }}" class="btn-dokumen view" target="_blank" title="Lihat">
                        <i class="fas fa-eye"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($surat->dokumen->count() > 0)
    <div class="dokumen-section">
        <h3><i class="fas fa-file-upload"></i> Dokumen Pendukung</h3>
        <div class="dokumen-list">
            @foreach($surat->dokumen as $dokumen)
            <div class="dokumen-item">
                <div class="dokumen-icon">
                    @php
                        $ext = pathinfo($dokumen->nama_file, PATHINFO_EXTENSION);
                        $icon = 'fa-file';
                        if(in_array($ext, ['pdf'])) $icon = 'fa-file-pdf';
                        elseif(in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) $icon = 'fa-file-image';
                        elseif(in_array($ext, ['doc', 'docx'])) $icon = 'fa-file-word';
                        elseif(in_array($ext, ['xls', 'xlsx'])) $icon = 'fa-file-excel';
                    @endphp
                    <i class="fas {{ $icon }}"></i>
                </div>
                <div class="dokumen-info">
                    <h4>{{ $dokumen->nama_file }}</h4>
                    <div class="dokumen-meta">
                        <span>{{ strtoupper($ext) }}</span>
                        <span>{{ round($dokumen->ukuran_file / 1024) }} KB</span>
                        @if($dokumen->status == 'diterima')
                        <span class="badge badge-success">Diterima</span>
                        @elseif($dokumen->status == 'ditolak')
                        <span class="badge badge-danger">Ditolak</span>
                        @else
                        <span class="badge badge-warning">Pending</span>
                        @endif
                    </div>
                    @if($dokumen->catatan)
                    <div class="dokumen-catatan">
                        <small>{{ $dokumen->catatan }}</small>
                    </div>
                    @endif
                </div>
                <div class="dokumen-actions">
                    <a href="{{ asset('storage/' . $dokumen->file_path) }}" class="btn-dokumen download" target="_blank" title="Download">
                        <i class="fas fa-download"></i>
                    </a>
                    <a href="{{ asset('storage/' . $dokumen->file_path) }}" class="btn-dokumen view" target="_blank" title="Lihat">
                        <i class="fas fa-eye"></i>
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($surat->riwayat->count() > 0)
    <div class="riwayat-section">
        <h3><i class="fas fa-history"></i> Riwayat Status</h3>
        <div class="riwayat-timeline">
            @foreach($surat->riwayat->sortByDesc('created_at') as $riwayat)
            <div class="riwayat-item">
                <div class="riwayat-content">
                    <h4>
                        @switch($riwayat->status)
                            @case('draft')
                                <i class="fas fa-file-draft"></i>
                                @break
                            @case('proses')
                                <i class="fas fa-spinner"></i>
                                @break
                            @case('selesai')
                                <i class="fas fa-check-circle"></i>
                                @break
                            @case('ditolak')
                                <i class="fas fa-times-circle"></i>
                                @break
                            @case('dibatalkan')
                                <i class="fas fa-ban"></i>
                                @break
                        @endswitch
                        Status diperbarui menjadi: {{ ucfirst($riwayat->status) }}
                    </h4>
                    <p>{{ $riwayat->keterangan }}</p>
                    <div class="riwayat-meta">
                        <span><i class="fas fa-user"></i> {{ $riwayat->user->nama ?? 'System' }}</span>
                        <span><i class="fas fa-clock"></i> {{ $riwayat->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="tracking-container">
        <div class="tracking-header">
            <h3><i class="fas fa-shipping-fast"></i> Tracking Pengajuan</h3>
        </div>
        <div class="tracking-steps">
            @php
                $steps = [
                    ['icon' => 'fa-file-signature', 'label' => 'Diajukan', 'status' => 'completed', 'date' => $surat->tanggal_pengajuan],
                    ['icon' => 'fa-clipboard-check', 'label' => 'Diverifikasi', 'status' => $surat->status == 'ditolak' ? 'pending' : ($surat->status == 'proses' || $surat->status == 'selesai' ? 'completed' : 'pending'), 'date' => $surat->created_at->addHours(2)],
                    ['icon' => 'fa-user-check', 'label' => 'Disetujui', 'status' => $surat->status == 'ditolak' ? 'pending' : ($surat->status == 'selesai' ? 'completed' : ($surat->status == 'proses' ? 'active' : 'pending')), 'date' => $surat->status == 'selesai' ? $surat->tanggal_selesai->subDay() : null],
                    ['icon' => 'fa-file-download', 'label' => 'Selesai', 'status' => $surat->status == 'selesai' ? 'completed' : ($surat->status == 'ditolak' ? 'cancelled' : 'pending'), 'date' => $surat->tanggal_selesai],
                ];
            @endphp
            
            @foreach($steps as $step)
            <div class="tracking-step">
                <div class="step-icon {{ $step['status'] }}">
                    <i class="fas {{ $step['icon'] }}"></i>
                </div>
                <div class="step-content">
                    <div class="step-label">{{ $step['label'] }}</div>
                    @if($step['date'])
                    <div class="step-date">{{ $step['date']->format('d/m/Y H:i') }}</div>
                    @else
                    <div class="step-date">-</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="surat-actions">
        @if($surat->status == 'proses')
        <form action="{{ route('surat.batal', $surat->id) }}" method="POST" style="display: inline;">
            @csrf
            @method('PUT')
            <button type="submit" class="btn-batal" onclick="return confirm('Apakah Anda yakin ingin membatalkan pengajuan surat ini?')">
                <i class="fas fa-times"></i> Batalkan Pengajuan
            </button>
        </form>
        @endif
        
        @if($surat->status == 'selesai' && $surat->file_surat)
        <a href="{{ route('surat.cetak', $surat->id) }}" class="btn-cetak" target="_blank">
            <i class="fas fa-print"></i> Cetak Surat
        </a>
        @endif
        
        <a href="{{ route('surat.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tracking animation
    const trackingSteps = document.querySelectorAll('.tracking-step');
    trackingSteps.forEach((step, index) => {
        setTimeout(() => {
            step.style.opacity = '1';
            step.style.transform = 'translateY(0)';
        }, index * 200);
    });

    // Dokumen preview
    const viewButtons = document.querySelectorAll('.btn-dokumen.view');
    viewButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.href;
            window.open(url, '_blank', 'width=800,height=600');
        });
    });
});
</script>
@endpush
@endsection