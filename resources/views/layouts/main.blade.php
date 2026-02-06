<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Desa Rambatan Wetan - @yield('title')</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @yield('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <h1>Desa Rambatan Wetan</h1>
                <p>Layanan Administrasi Digital</p>
            </div>
            <div class="nav-links">
                @auth
                <a href="{{ route('dashboard') }}" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="{{ route('surat.index') }}" class="nav-link"><i class="fas fa-envelope"></i> Surat</a>
                <a href="{{ route('layanan.index') }}" class="nav-link"><i class="fas fa-concierge-bell"></i> Layanan</a>
                <a href="{{ route('profile') }}" class="nav-link"><i class="fas fa-user"></i> Profil</a>
                <form action="{{ route('logout') }}" method="POST" class="logout-form">
                    @csrf
                    <button type="submit" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Keluar</button>
                </form>
                @endauth
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            @yield('content')
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; {{ date('Y') }} Desa Rambatan Wetan. Hak Cipta Dilindungi.</p>
            <p>Jl. Pintu Air No.97 KM.5 Desa Rambatan Wetan Sindang - Indramayu | Email: desa@rambatanwetan.id | Telp: 087717631112</p>
        </div>
    </footer>

    @yield('scripts')
</body>
</html>