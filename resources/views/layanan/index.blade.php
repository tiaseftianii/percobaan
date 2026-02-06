@extends('layouts.main')

@section('title', 'Layanan Desa')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/layanan.css') }}">
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <h1>
            <i class="fas fa-concierge-bell"></i>
            Layanan Desa
        </h1>
        <p class="page-subtitle">Temukan layanan administrasi yang tersedia</p>
    </div>
</div>

<!-- Search and Filter -->
<div class="card search-card">
    <div class="card-body">
        <div class="search-container">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" 
                       id="searchInput" 
                       placeholder="Cari layanan..."
                       class="form-control search-input">
                <button class="btn btn-primary search-btn">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Category Tabs -->
<div class="category-tabs-container">
    <div class="category-tabs">
        <button class="category-btn active" data-category="all">
            <i class="fas fa-layer-group"></i> Semua
        </button>
        <button class="category-btn" data-category="surat">
            <i class="fas fa-file-alt"></i> Surat
        </button>
        <button class="category-btn" data-category="administrasi">
            <i class="fas fa-clipboard-check"></i> Administrasi
        </button>
        <button class="category-btn" data-category="kependudukan">
            <i class="fas fa-users"></i> Kependudukan
        </button>
        <button class="category-btn" data-category="gratis">
            <i class="fas fa-hand-holding-heart"></i> Gratis
        </button>
        <button class="category-btn" data-category="berbayar">
            <i class="fas fa-money-bill-wave"></i> Berbayar
        </button>
    </div>
</div>

<!-- Layanan Grid -->
<div class="layanan-grid" id="layananGrid">
    @forelse($layanan as $item)
    <div class="layanan-card" data-category="{{ $item->category ?? 'administrasi' }}" data-price="{{ $item->biaya == 0 ? 'gratis' : 'berbayar' }}">
        <div class="layanan-header">
            <div class="layanan-icon">
                <i class="{{ $item->icon ?? 'fas fa-concierge-bell' }}"></i>
            </div>
            @if($item->biaya == 0)
            <span class="price-badge free">GRATIS</span>
            @else
            <span class="price-badge paid">Rp {{ number_format($item->biaya, 0, ',', '.') }}</span>
            @endif
        </div>
        
        <div class="layanan-body">
            <h3 class="layanan-title">{{ $item->nama_layanan }}</h3>
            <p class="layanan-description">{{ $item->deskripsi }}</p>
            
            <div class="layanan-meta">
                <div class="meta-item">
                    <i class="fas fa-clock"></i>
                    <span>{{ $item->lama_proses }} hari kerja</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-file-alt"></i>
                    <span>{{ $item->requirements_count ?? 3 }} dokumen</span>
                </div>
            </div>
            
            @if($item->persyaratan)
            <div class="layanan-requirements">
                <h4><i class="fas fa-clipboard-list"></i> Persyaratan:</h4>
                <ul>
                    @php
                        $requirements = explode(',', $item->persyaratan);
                        $displayRequirements = array_slice($requirements, 0, 3);
                    @endphp
                    
                    @foreach($displayRequirements as $req)
                        <li><i class="fas fa-check-circle"></i> {{ trim($req) }}</li>
                    @endforeach
                    
                    @if(count($requirements) > 3)
                        <li class="more-requirements">
                            <i class="fas fa-ellipsis-h"></i> {{ count($requirements) - 3 }} persyaratan lainnya
                        </li>
                    @endif
                </ul>
            </div>
            @endif
        </div>
        
        <div class="layanan-footer">
            <a href="{{ route('layanan.show', $item->id) }}" class="btn btn-primary btn-block">
                <i class="fas fa-info-circle"></i> Detail Layanan
            </a>
            <a href="{{ route('surat.create') }}?layanan={{ $item->id }}" class="btn btn-success btn-block mt-2">
                <i class="fas fa-file-import"></i> Ajukan Sekarang
            </a>
        </div>
    </div>
    @empty
    <div class="no-data">
        <div class="no-data-icon">
            <i class="fas fa-concierge-bell fa-3x"></i>
        </div>
        <h3>Belum Ada Layanan Tersedia</h3>
        <p>Maaf, saat ini belum ada layanan yang tersedia. Silakan coba lagi nanti.</p>
    </div>
    @endforelse
</div>

<!-- Popular Layanan -->
<div class="card popular-card">
    <div class="card-header">
        <h3><i class="fas fa-fire"></i> Layanan Populer</h3>
    </div>
    <div class="card-body">
        <div class="popular-grid">
            <div class="popular-item">
                <div class="popular-rank">1</div>
                <div class="popular-icon">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
                <div class="popular-content">
                    <h4>Surat Keterangan Tidak Mampu</h4>
                    <p>Diajukan 245 kali bulan ini</p>
                </div>
                <div class="popular-actions">
                    <a href="{{ route('layanan.show', 1) }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-info-circle"></i>
                    </a>
                </div>
            </div>
            
            <div class="popular-item">
                <div class="popular-rank">2</div>
                <div class="popular-icon">
                    <i class="fas fa-home"></i>
                </div>
                <div class="popular-content">
                    <h4>Surat Keterangan Domisili</h4>
                    <p>Diajukan 189 kali bulan ini</p>
                </div>
                <div class="popular-actions">
                    <a href="{{ route('layanan.show', 2) }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-info-circle"></i>
                    </a>
                </div>
            </div>
            
            <div class="popular-item">
                <div class="popular-rank">3</div>
                <div class="popular-icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="popular-content">
                    <h4>Surat Keterangan Usaha</h4>
                    <p>Diajukan 156 kali bulan ini</p>
                </div>
                <div class="popular-actions">
                    <a href="{{ route('layanan.show', 3) }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-info-circle"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Information Section -->
<div class="card info-card">
    <div class="card-header">
        <h3><i class="fas fa-info-circle"></i> Informasi Penting</h3>
    </div>
    <div class="card-body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="info-content">
                    <h4>Jam Operasional</h4>
                    <p>Senin - Jumat: 08:00 - 16:00 WIB</p>
                    <p>Sabtu: 08:00 - 12:00 WIB</p>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-file-contract"></i>
                </div>
                <div class="info-content">
                    <h4>Dokumen Wajib</h4>
                    <p>Fotocopy KTP dan KK wajib dibawa untuk semua pengajuan</p>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <div class="info-content">
                    <h4>Kontak Darurat</h4>
                    <p>Hubungi (021) 1234-5678 untuk bantuan darurat</p>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="info-content">
                    <h4>Perkiraan Waktu</h4>
                    <p>Proses layanan umumnya 3-5 hari kerja setelah dokumen lengkap</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('searchInput');
    const searchBtn = document.querySelector('.search-btn');
    const layananCards = document.querySelectorAll('.layanan-card');
    
    function filterLayanan() {
        const searchTerm = searchInput.value.toLowerCase();
        const activeCategory = document.querySelector('.category-btn.active').dataset.category;
        
        layananCards.forEach(card => {
            const title = card.querySelector('.layanan-title').textContent.toLowerCase();
            const description = card.querySelector('.layanan-description').textContent.toLowerCase();
            const category = card.dataset.category;
            const priceType = card.dataset.price;
            
            const matchesSearch = title.includes(searchTerm) || description.includes(searchTerm);
            const matchesCategory = activeCategory === 'all' || 
                                   (activeCategory === 'surat' && category === 'surat') ||
                                   (activeCategory === 'administrasi' && category === 'administrasi') ||
                                   (activeCategory === 'kependudukan' && category === 'kependudukan') ||
                                   (activeCategory === 'gratis' && priceType === 'gratis') ||
                                   (activeCategory === 'berbayar' && priceType === 'berbayar');
            
            if (matchesSearch && matchesCategory) {
                card.style.display = 'block';
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100);
            } else {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.display = 'none';
                }, 300);
            }
        });
    }
    
    searchInput.addEventListener('input', filterLayanan);
    searchBtn.addEventListener('click', filterLayanan);
    
    // Category filter
    const categoryBtns = document.querySelectorAll('.category-btn');
    categoryBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            categoryBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            filterLayanan();
        });
    });
    
    // Animate cards on load
    layananCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Requirements toggle
    document.querySelectorAll('.more-requirements').forEach(item => {
        item.addEventListener('click', function() {
            const list = this.closest('ul');
            const hiddenItems = list.querySelectorAll('li.hidden');
            
            if (hiddenItems.length > 0) {
                hiddenItems.forEach(li => li.style.display = 'list-item');
                this.innerHTML = '<i class="fas fa-chevron-up"></i> Tampilkan lebih sedikit';
            } else {
                const allItems = list.querySelectorAll('li');
                allItems.forEach((li, idx) => {
                    if (idx > 2 && idx < allItems.length - 1) {
                        li.style.display = 'none';
                        li.classList.add('hidden');
                    }
                });
                this.innerHTML = '<i class="fas fa-ellipsis-h"></i> Lihat lebih banyak';
            }
        });
    });
});
</script>
@endpush
@endsection