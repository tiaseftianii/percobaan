<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Desa Rambatan Wetan</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <i class="fas fa-village"></i>
                <h1>Desa Rambatan Wetan</h1>
            </div>
            <p>Layanan Administrasi Digital</p>
        </div>

        <div class="login-card">
            <h2><i class="fas fa-sign-in-alt"></i> Masuk ke Akun</h2>
            
            @if ($errors->any())
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Masuk
                </button>
            </form>

            <div class="login-footer">
                <p>Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a></p>
            </div>
        </div>

        <div class="login-info">
            <h3><i class="fas fa-info-circle"></i> Informasi</h3>
            <p>Gunakan email dan password yang telah terdaftar untuk mengakses layanan administrasi desa.</p>
            <p>Jika mengalami kendala, hubungi admin desa di (021) 12345678.</p>
        </div>
    </div>
</body>
</html>