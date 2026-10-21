<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk ke Sistem') — {{ config('app.name', 'Apotek Azka Jaya Farma') }}</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Bootstrap Icons 1.11.3 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Azka Jaya Farma Custom Theme -->
    <link rel="stylesheet" href="{{ asset('css/azka-theme.css') }}">

    <style>
        body.azka-auth-bg {
            min-height: 100vh;
            background: radial-gradient(circle at 10% 20%, rgba(21, 128, 61, 0.08) 0%, rgba(248, 250, 252, 1) 90%),
                        linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .azka-auth-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border: 1px solid var(--azka-border);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06), 0 4px 6px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }
        .azka-auth-header {
            background: linear-gradient(135deg, #0b2f19 0%, #15803d 100%);
            color: #ffffff;
            padding: 2.25rem 2rem 2rem;
            text-align: center;
        }
        .azka-auth-body {
            padding: 2.25rem 2rem;
        }
    </style>
</head>
<body class="azka-auth-bg">

    <div class="azka-auth-card">
        <!-- Header Branding -->
        <div class="azka-auth-header">
            <div class="d-inline-flex align-items-center justify-content-center bg-white text-success rounded-circle shadow-sm mb-3" style="width: 56px; height: 56px;">
                <i class="bi bi-capsule-pill fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1">Apotek Azka Jaya Farma</h4>
            <p class="small text-white-50 mb-0">Sistem Manajemen Persediaan & Keuangan</p>
        </div>

        <!-- Body Form -->
        <div class="azka-auth-body">
            @include('partials.alerts')
            @yield('content')
        </div>

        <!-- Footer Notice -->
        <div class="bg-light p-3 text-center border-top small text-muted">
            <i class="bi bi-shield-lock-fill text-success me-1"></i> Akses terbatas hanya untuk petugas berwenang
        </div>
    </div>

    <!-- Bootstrap 5.3.3 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    @stack('scripts')
</body>
</html>
