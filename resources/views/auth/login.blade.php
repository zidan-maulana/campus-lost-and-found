<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Masuk &amp; Daftar — UMBFind</title>
    <meta name="description" content="Masuk ke platform resmi pelaporan barang hilang civitas Universitas Mercu Buana.">
    <meta name="theme-color" content="#0c487b">

    <!-- Favicon -->
    <link rel="icon" type="image/webp" href="{{ asset('images/logo.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <!-- Google Fonts: Inter & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500&family=Plus+Jakarta+Sans:ital,wght@0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (via local Vite or CDN build) -->
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            navy: {
                                900: '#0b192c',
                                800: '#0c487b',
                                700: '#0c559c',
                            },
                            brand: {
                                blue: '#1572b8',
                                sky: '#2aa5e0',
                                soft: '#e0f2fe',
                            }
                        },
                        fontFamily: {
                            sans: ['Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif],
                            heading: ['Plus Jakarta Sans', 'Inter', sans-serif]
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        :root {
            --color-navy-dark: #0b192c;
            --color-navy-brand: #0c487b;
            --color-blue-brand: #1572b8;
            --color-blue-sky: #2aa5e0;
            --color-blue-soft: #e0f2fe;
            --color-text-main: #0f172a;
            --color-text-muted: #64748b;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
            color: var(--color-text-main);
            -webkit-font-smoothing: antialiased;
            box-sizing: border-box;
            position: relative;
            overflow-x: hidden;
        }

        /* Main Auth Card Container (Clean, Elegant, Rounded 26px) */
        .auth-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border-radius: 26px;
            box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.08), 0 4px 12px rgba(15, 23, 42, 0.04);
            border: 1px solid #e2e8f0;
            padding: 2rem 1.85rem;
            box-sizing: border-box;
            transition: all 0.25s ease;
        }

        /* Card Header Row (Back Button & Centered Title) */
        .auth-header {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.15rem;
        }

        .auth-back-btn {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.18s ease;
            cursor: pointer;
        }

        .auth-back-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0b192c;
            transform: translateY(-50%) translateX(-2px);
        }

        .auth-back-btn svg {
            width: 15px;
            height: 15px;
            stroke-width: 2.4;
        }

        .auth-title {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: #0b192c;
            letter-spacing: -0.025em;
            text-align: center;
            line-height: 1.25;
        }

        /* Segmented Tab Pill Control (Masuk / Daftar) */
        .auth-segmented-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 1.35rem;
        }

        .auth-segmented-pill {
            background: #f1f5f9;
            border-radius: 9999px;
            padding: 3px;
            display: inline-flex;
            gap: 3px;
            box-sizing: border-box;
            border: 1px solid rgba(226, 232, 240, 0.6);
        }

        .auth-segment-btn {
            background: transparent;
            border: none;
            color: #64748b;
            font-family: 'Inter', sans-serif;
            font-size: 0.8125rem;
            font-weight: 500;
            padding: 0.38rem 1.35rem;
            border-radius: 9999px;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            line-height: 1.25;
            user-select: none;
        }

        .auth-segment-btn:hover:not(.active) {
            color: #0b192c;
        }

        .auth-segment-btn.active {
            background: linear-gradient(135deg, #0c5ea8 0%, #1572b8 55%, #2aa5e0 100%);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(12, 94, 168, 0.26);
        }

        /* Form Controls */
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .auth-input-group {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .auth-input-icon {
            position: absolute;
            left: 0.95rem;
            color: #94a3b8;
            pointer-events: none;
            width: 16px;
            height: 16px;
            stroke-width: 2;
            transition: color 0.15s ease;
        }

        .auth-input {
            width: 100%;
            height: 44px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 0 0.85rem 0 2.65rem;
            font-size: 0.84rem;
            font-family: 'Inter', sans-serif;
            color: #0f172a;
            background: #ffffff;
            box-sizing: border-box;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
            outline: none;
        }

        .auth-input.has-toggle {
            padding-right: 2.65rem;
        }

        .auth-input::placeholder {
            color: #94a3b8;
            font-size: 0.835rem;
        }

        .auth-input:focus {
            border-color: #1572b8;
            box-shadow: 0 0 0 3px rgba(21, 114, 184, 0.12);
        }

        .auth-input-group:focus-within .auth-input-icon {
            color: #1572b8;
        }

        .auth-password-toggle {
            position: absolute;
            right: 0.65rem;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.35rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s ease;
        }

        .auth-password-toggle:hover {
            color: #475569;
        }

        .auth-password-toggle svg {
            width: 16px;
            height: 16px;
            stroke-width: 2;
        }

        /* Checkbox & Forgot Password Row */
        .auth-extras-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: -0.2rem;
            margin-bottom: 0.2rem;
            font-size: 0.8rem;
        }

        .auth-remember-label {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: #64748b;
            cursor: pointer;
            user-select: none;
            font-weight: 400;
        }

        .auth-remember-input {
            width: 15px;
            height: 15px;
            border-radius: 4px;
            border: 1.5px solid #cbd5e1;
            cursor: pointer;
            accent-color: #1572b8;
        }

        .auth-forgot-link {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.15s ease;
        }

        .auth-forgot-link:hover {
            color: #0c5ea8;
            text-decoration: underline;
        }

        .auth-input-row {
            display: flex;
            gap: 0.65rem;
            width: 100%;
        }

        .auth-terms-label {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            font-size: 0.775rem;
            color: #475569;
            margin: 0.2rem 0 0.35rem;
            line-height: 1.45;
            cursor: pointer;
            text-align: left;
            user-select: none;
        }

        .auth-terms-input {
            width: 16px;
            height: 16px;
            margin-top: 1.5px;
            accent-color: #1572b8;
            cursor: pointer;
            flex-shrink: 0;
            border-radius: 4px;
        }

        .auth-terms-text {
            flex: 1;
        }

        .auth-input-hint {
            font-size: 0.72rem;
            color: #64748b;
            margin-top: -0.35rem;
            margin-bottom: 0.15rem;
            padding-left: 0.25rem;
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Primary Submit Button */
        .auth-submit-btn {
            width: 100%;
            height: 44px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #0c5ea8 0%, #1572b8 55%, #2aa5e0 100%);
            color: #ffffff;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 0.885rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            box-shadow: 0 3px 14px rgba(12, 94, 168, 0.25);
            transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.1s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 0.15rem;
        }

        .auth-submit-btn:hover {
            background: linear-gradient(135deg, #0a4d8d 0%, #1369aa 55%, #2499d3 100%);
            box-shadow: 0 5px 18px rgba(12, 94, 168, 0.3);
        }

        .auth-submit-btn:active {
            transform: scale(0.99);
        }

        /* Divider "Atau" */
        .auth-divider {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin: 0.35rem 0;
        }

        .auth-divider-line {
            flex: 1;
            height: 1px;
            background-color: #e2e8f0;
        }

        .auth-divider-text {
            color: #94a3b8;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: capitalize;
        }

        /* Social Login Button ("Masuk dengan Google") */
        .auth-social-btn {
            width: 100%;
            height: 42px;
            border-radius: 9999px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #1e293b;
            font-family: 'Inter', sans-serif;
            font-size: 0.835rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            text-decoration: none;
            box-sizing: border-box;
        }

        .auth-social-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .auth-google-icon {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        /* Alert Notifications */
        .auth-alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 0.65rem 0.85rem;
            border-radius: 10px;
            font-size: 0.785rem;
            margin-bottom: 1rem;
            line-height: 1.45;
        }

        .auth-alert-success {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #15803d;
            padding: 0.65rem 0.85rem;
            border-radius: 10px;
            font-size: 0.785rem;
            margin-bottom: 1rem;
            line-height: 1.45;
        }

        /* Modal Lupa Kata Sandi */
        .auth-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .auth-modal-overlay.active { display: flex; }
        .auth-modal-card {
            background: #ffffff;
            border-radius: 22px;
            width: 100%;
            max-width: 390px;
            padding: 1.5rem 1.4rem;
            box-shadow: 0 20px 35px rgba(15, 23, 42, 0.18);
            border: 1px solid #e2e8f0;
            box-sizing: border-box;
        }
        .auth-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 0.65rem;
        }
        .auth-modal-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 1.12rem;
            font-weight: 700;
            color: #0b192c;
            margin: 0;
        }
        .auth-modal-close {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #f1f5f9;
            border: none;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .auth-modal-close:hover { background: #e2e8f0; color: #0f172a; }
        .auth-modal-desc {
            font-size: 0.81rem;
            color: #64748b;
            line-height: 1.45;
            margin: 0 0 1rem 0;
        }
        .auth-modal-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.4rem;
            font-size: 0.78rem;
        }
        .auth-modal-link-btn {
            background: none;
            border: none;
            padding: 0;
            font-family: inherit;
            font-size: 0.78rem;
            font-weight: 600;
            color: #1572b8;
            cursor: pointer;
        }
        .auth-modal-link-btn.muted { color: #64748b; font-weight: 500; }

        /* Mobile Adjustments */
        @media (max-width: 480px) {
            body {
                padding: 1.5rem 1.65rem;
            }
            .auth-card {
                padding: 1.65rem 1.25rem;
                border-radius: 22px;
                max-width: 325px;
                margin: 0 auto;
            }
            .auth-title {
                font-size: 1.35rem;
            }
            .auth-back-btn {
                width: 30px;
                height: 30px;
            }
            .auth-back-btn svg {
                width: 14px;
                height: 14px;
            }
            .auth-segment-btn {
                padding: 0.35rem 1.15rem;
                font-size: 0.775rem;
            }
            .auth-input {
                height: 42px;
                font-size: 0.8125rem;
                border-radius: 11px;
            }
            .auth-submit-btn {
                height: 42px;
                font-size: 0.84rem;
            }
            .auth-social-btn {
                height: 40px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>

    @php
        $isRegisterMode = ($mode ?? 'login') === 'register' 
            || $errors->has('name') 
            || $errors->has('nim') 
            || $errors->has('phone') 
            || $errors->has('terms') 
            || $errors->has('password_confirmation')
            || old('nim') 
            || old('phone')
            || old('terms');
    @endphp

    <!-- Centered Modern Auth Card (Sesuai Referensi Acuan) -->
    <div class="auth-card">
        
        <!-- Top Row: Circular Back Arrow & Centered Heading -->
        <div class="auth-header">
            <a href="{{ route('landing') }}" class="auth-back-btn" title="Kembali ke Beranda" aria-label="Kembali ke Beranda">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </a>
            <h1 class="auth-title" id="auth-main-title">
                {{ $isRegisterMode ? 'Daftar Akun' : 'Selamat Datang' }}
            </h1>
        </div>

        <!-- Segmented Tab Pills (Masuk / Daftar) -->
        <div class="auth-segmented-wrap">
            <div class="auth-segmented-pill" role="tablist">
                <button type="button" 
                        class="auth-segment-btn {{ !$isRegisterMode ? 'active' : '' }}" 
                        id="tab-btn-login" 
                        onclick="switchAuthTab('login')" 
                        role="tab" 
                        aria-selected="{{ !$isRegisterMode ? 'true' : 'false' }}">
                    Masuk
                </button>
                <button type="button" 
                        class="auth-segment-btn {{ $isRegisterMode ? 'active' : '' }}" 
                        id="tab-btn-register" 
                        onclick="switchAuthTab('register')" 
                        role="tab" 
                        aria-selected="{{ $isRegisterMode ? 'true' : 'false' }}">
                    Daftar
                </button>
            </div>
        </div>

        <!-- Validation / Session Feedback -->
        @if ($errors->any())
            <div class="auth-alert-error" role="alert">
                <ul class="list-disc list-inside space-y-0.5 m-0 p-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success') || session('status'))
            <div class="auth-alert-success" role="status">
                {{ session('success') ?? session('status') }}
            </div>
        @endif

        <div id="user-login-ajax-success" class="auth-alert-success" style="display: none;" role="status"></div>

        <!-- Form 1: Mode Masuk (Login) -->
        <form id="form-login" 
              method="POST" 
              action="{{ route('login.post') }}" 
              class="auth-form" 
              style="display: {{ !$isRegisterMode ? 'flex' : 'none' }};">
            @csrf
            <input type="hidden" name="redirect" value="{{ request()->query('redirect', '') }}">

            <!-- Alamat Email -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <input type="email" 
                       name="email" 
                       id="login-email-input"
                       value="{{ old('email') }}" 
                       class="auth-input" 
                       placeholder="Masukkan email kampus (@mercubuana.ac.id)" 
                       required 
                       autocomplete="email">
            </div>

            <!-- Kata Sandi -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input type="password" 
                       name="password" 
                       id="login-password-input" 
                       class="auth-input has-toggle" 
                       placeholder="Masukkan kata sandi" 
                       required 
                       autocomplete="current-password">
                <button type="button" 
                        class="auth-password-toggle" 
                        onclick="togglePasswordVisibility('login-password-input', this)" 
                        title="Tampilkan / Sembunyikan Kata Sandi"
                        aria-label="Tampilkan / Sembunyikan Kata Sandi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <!-- Ingat saya & Lupa kata sandi -->
            <div class="auth-extras-row">
                <label class="auth-remember-label">
                    <input type="checkbox" name="remember" value="1" class="auth-remember-input" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>
                <button type="button" onclick="openUserForgotPasswordModal()" class="auth-forgot-link" style="background:none;border:none;padding:0;font-family:inherit;font-size:0.8rem;cursor:pointer;">
                    Lupa kata sandi?
                </button>
            </div>

            <!-- Tombol Masuk -->
            <button type="submit" class="auth-submit-btn">
                Masuk
            </button>
        </form>

        <!-- Form 2: Mode Daftar (Register) -->
        <form id="form-register" 
              method="POST" 
              action="{{ route('register.post') }}" 
              class="auth-form" 
              style="display: {{ $isRegisterMode ? 'flex' : 'none' }};">
            @csrf

            <!-- Nama Lengkap -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <input type="text" 
                       name="name" 
                       value="{{ old('name') }}" 
                       class="auth-input" 
                       placeholder="Masukkan nama lengkap" 
                       required 
                       autocomplete="name">
            </div>

            <!-- NIM (Nomor Induk Mahasiswa) -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                    <line x1="7" y1="8" x2="13" y2="8"></line>
                    <line x1="7" y1="12" x2="17" y2="12"></line>
                </svg>
                <input type="text" 
                       name="nim" 
                       value="{{ old('nim') }}" 
                       class="auth-input" 
                       placeholder="Masukkan NIM (41520xxxxx)" 
                       inputmode="numeric"
                       pattern="[0-9]{6,20}"
                       title="NIM berupa angka, 6–20 digit"
                       required
                       autocomplete="off">
            </div>

            <!-- No. WhatsApp -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
                <input type="tel" 
                       name="phone" 
                       value="{{ old('phone') }}" 
                       class="auth-input" 
                       placeholder="No. WhatsApp (08xxxxxxxxxx)" 
                       autocomplete="tel">
            </div>

            <!-- Alamat Email Kampus -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <input type="email" 
                       name="email" 
                       id="register-email-input"
                       value="{{ old('email') }}" 
                       class="auth-input" 
                       placeholder="Masukkan email kampus (@mercubuana.ac.id)" 
                       required 
                       autocomplete="email">
            </div>
            @if(!empty($domains))
                <div class="auth-input-hint">Domain resmi: mercubuana.ac.id & student</div>
            @endif

            <!-- Kata Sandi Baru -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input type="password" 
                       name="password" 
                       id="register-password-input" 
                       class="auth-input has-toggle" 
                       placeholder="Buat kata sandi baru (min. 8 karakter)" 
                       required 
                       autocomplete="new-password">
                <button type="button" 
                        class="auth-password-toggle" 
                        onclick="togglePasswordVisibility('register-password-input', this)" 
                        title="Tampilkan / Sembunyikan Kata Sandi"
                        aria-label="Tampilkan / Sembunyikan Kata Sandi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <!-- Konfirmasi Kata Sandi (Tulis Ulang) -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <input type="password" 
                       name="password_confirmation" 
                       id="register-password-confirm-input" 
                       class="auth-input has-toggle" 
                       placeholder="Tulis ulang kata sandi" 
                       required 
                       autocomplete="new-password">
                <button type="button" 
                        class="auth-password-toggle" 
                        onclick="togglePasswordVisibility('register-password-confirm-input', this)" 
                        title="Tampilkan / Sembunyikan Konfirmasi Kata Sandi"
                        aria-label="Tampilkan / Sembunyikan Konfirmasi Kata Sandi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <!-- Checkbox Syarat & Ketentuan -->
            <label class="auth-terms-label">
                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required class="auth-terms-input">
                <span class="auth-terms-text">Saya menyetujui aturan penggunaan dan kebijakan privasi FindUMB.</span>
            </label>

            <!-- Tombol Daftar -->
            <button type="submit" class="auth-submit-btn">
                Daftar Sekarang
            </button>
        </form>

    </div>

    <!-- Modal Lupa Kata Sandi Civitas (2 Langkah OTP) -->
    <div id="modal-user-forgot" class="auth-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="user-forgot-title" onclick="if(event.target === this) closeUserForgotPasswordModal()">
        <div class="auth-modal-card">
            <div class="auth-modal-header">
                <h2 class="auth-modal-title" id="user-forgot-title">Lupa Kata Sandi</h2>
                <button type="button" class="auth-modal-close" onclick="closeUserForgotPasswordModal()" aria-label="Tutup">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div id="user-forgot-error" class="auth-alert-error" style="display: none; margin-bottom: 0.8rem;" role="alert"></div>

            <div id="user-forgot-step-1">
                <p class="auth-modal-desc">
                    Masukkan email kampusmu. Kami akan mengirim kode OTP 6 digit untuk reset kata sandi.
                </p>
                <form onsubmit="handleUserSendResetOtp(event)" class="auth-form">
                    <div class="auth-input-group">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <input type="email" id="user-forgot-email" class="auth-input" placeholder="Email kampus (@mercubuana.ac.id)" required autocomplete="email">
                    </div>
                    <button type="submit" class="auth-submit-btn" id="btn-user-send-otp">
                        Kirim Kode OTP
                    </button>
                </form>
            </div>

            <div id="user-forgot-step-2" style="display: none;">
                <p class="auth-modal-desc">
                    Masukkan kode 6 digit yang dikirim ke <strong id="user-forgot-target" style="color:#0c487b;word-break:break-all;"></strong>.
                </p>
                <form onsubmit="handleUserVerifyReset(event)" class="auth-form">
                    <input type="text" id="user-forgot-otp" class="auth-input" placeholder="000000" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" required style="padding:0 0.85rem;text-align:center;letter-spacing:0.35em;font-size:1.1rem;font-weight:700;">

                    <div class="auth-input-group">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" id="user-forgot-password" class="auth-input has-toggle" placeholder="Kata sandi baru (min. 8 karakter)" minlength="8" required autocomplete="new-password">
                        <button type="button" class="auth-password-toggle" onclick="togglePasswordVisibility('user-forgot-password', this)" aria-label="Tampilkan sandi">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>

                    <div class="auth-input-group">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        <input type="password" id="user-forgot-password-confirm" class="auth-input has-toggle" placeholder="Ulangi kata sandi baru" minlength="8" required autocomplete="new-password">
                        <button type="button" class="auth-password-toggle" onclick="togglePasswordVisibility('user-forgot-password-confirm', this)" aria-label="Tampilkan konfirmasi sandi">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>

                    <button type="submit" class="auth-submit-btn" id="btn-user-reset-submit">
                        Simpan Kata Sandi Baru
                    </button>

                    <div class="auth-modal-links">
                        <button type="button" id="btn-user-resend-otp" class="auth-modal-link-btn" onclick="resendUserResetOtp()">Kirim Ulang OTP</button>
                        <button type="button" class="auth-modal-link-btn muted" onclick="userForgotBackToStep1()">Ganti Email</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Switch between Masuk and Daftar tabs seamlessly
        function switchAuthTab(targetMode) {
            const btnLogin = document.getElementById('tab-btn-login');
            const btnRegister = document.getElementById('tab-btn-register');
            const formLogin = document.getElementById('form-login');
            const formRegister = document.getElementById('form-register');
            const mainTitle = document.getElementById('auth-main-title');

            if (targetMode === 'register') {
                btnLogin.classList.remove('active');
                btnLogin.setAttribute('aria-selected', 'false');
                btnRegister.classList.add('active');
                btnRegister.setAttribute('aria-selected', 'true');

                formLogin.style.display = 'none';
                formRegister.style.display = 'flex';

                mainTitle.textContent = 'Daftar Akun';
                if (window.history && window.history.pushState) {
                    window.history.pushState(null, '', '{{ route("register") }}');
                }
            } else {
                btnRegister.classList.remove('active');
                btnRegister.setAttribute('aria-selected', 'false');
                btnLogin.classList.add('active');
                btnLogin.setAttribute('aria-selected', 'true');

                formRegister.style.display = 'none';
                formLogin.style.display = 'flex';

                mainTitle.textContent = 'Selamat Datang';
                if (window.history && window.history.pushState) {
                    window.history.pushState(null, '', '{{ route("login") }}');
                }
            }
        }

        window.addEventListener('popstate', () => {
            const path = window.location.pathname;
            if (path.includes('register')) {
                switchAuthTab('register');
            } else {
                switchAuthTab('login');
            }
        });

        // Toggle password visibility (show/hide)
        function togglePasswordVisibility(inputId, toggleBtn) {
            const input = document.getElementById(inputId);
            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                toggleBtn.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                `;
            } else {
                input.type = 'password';
                toggleBtn.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                `;
            }
        }

        // Lupa Kata Sandi Civitas (OTP 2 langkah)
        const USER_CSRF = '{{ csrf_token() }}';
        let userResetEmail = '';
        let userResendTimer = null;

        function openUserForgotPasswordModal() {
            const loginEmail = document.getElementById('login-email-input')?.value.trim() || '';
            if (loginEmail) document.getElementById('user-forgot-email').value = loginEmail;
            userForgotBackToStep1();
            document.getElementById('modal-user-forgot').classList.add('active');
        }

        function closeUserForgotPasswordModal() {
            document.getElementById('modal-user-forgot').classList.remove('active');
            if (userResendTimer) clearInterval(userResendTimer);
        }

        function showUserForgotError(msg) {
            const el = document.getElementById('user-forgot-error');
            el.textContent = msg;
            el.style.display = 'block';
        }

        function hideUserForgotError() {
            const el = document.getElementById('user-forgot-error');
            el.textContent = '';
            el.style.display = 'none';
        }

        function userForgotBackToStep1() {
            hideUserForgotError();
            document.getElementById('user-forgot-step-1').style.display = 'block';
            document.getElementById('user-forgot-step-2').style.display = 'none';
            document.getElementById('user-forgot-title').textContent = 'Lupa Kata Sandi';
            if (userResendTimer) clearInterval(userResendTimer);
        }

        function startUserResendCooldown(seconds) {
            const btn = document.getElementById('btn-user-resend-otp');
            let left = seconds;
            btn.disabled = true;
            btn.style.color = '#94a3b8';
            btn.textContent = `Kirim Ulang (${left}s)`;
            if (userResendTimer) clearInterval(userResendTimer);
            userResendTimer = setInterval(() => {
                left--;
                if (left <= 0) {
                    clearInterval(userResendTimer);
                    btn.disabled = false;
                    btn.style.color = '#1572b8';
                    btn.textContent = 'Kirim Ulang OTP';
                } else {
                    btn.textContent = `Kirim Ulang (${left}s)`;
                }
            }, 1000);
        }

        async function handleUserSendResetOtp(e) {
            e.preventDefault();
            hideUserForgotError();
            const email = document.getElementById('user-forgot-email').value.trim();
            if (!email) return;

            const btn = document.getElementById('btn-user-send-otp');
            btn.disabled = true;
            btn.textContent = 'Mengirim...';

            try {
                const res = await fetch('{{ route("password.forgot.otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': USER_CSRF,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ email }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    showUserForgotError(data.message || 'Gagal mengirim kode OTP.');
                    return;
                }
                userResetEmail = email;
                document.getElementById('user-forgot-target').textContent = email;
                document.getElementById('user-forgot-step-1').style.display = 'none';
                document.getElementById('user-forgot-step-2').style.display = 'block';
                document.getElementById('user-forgot-title').textContent = 'Reset Kata Sandi';
                document.getElementById('user-forgot-otp').value = '';
                document.getElementById('user-forgot-password').value = '';
                document.getElementById('user-forgot-password-confirm').value = '';
                document.getElementById('user-forgot-otp').focus();
                startUserResendCooldown(60);
            } catch (err) {
                showUserForgotError('Terjadi kesalahan koneksi. Coba lagi.');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Kirim Kode OTP';
            }
        }

        async function resendUserResetOtp() {
            if (!userResetEmail) return;
            const btn = document.getElementById('btn-user-resend-otp');
            if (btn.disabled) return;
            hideUserForgotError();
            btn.disabled = true;
            btn.textContent = 'Mengirim...';
            try {
                const res = await fetch('{{ route("password.forgot.otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': USER_CSRF,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ email: userResetEmail }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    showUserForgotError(data.message || 'Gagal mengirim ulang OTP.');
                    btn.disabled = false;
                    btn.textContent = 'Kirim Ulang OTP';
                    return;
                }
                startUserResendCooldown(60);
            } catch (err) {
                showUserForgotError('Gagal terhubung ke server.');
                btn.disabled = false;
                btn.textContent = 'Kirim Ulang OTP';
            }
        }

        async function handleUserVerifyReset(e) {
            e.preventDefault();
            hideUserForgotError();
            const otp = document.getElementById('user-forgot-otp').value.trim();
            const password = document.getElementById('user-forgot-password').value;
            const password_confirmation = document.getElementById('user-forgot-password-confirm').value;

            if (password !== password_confirmation) {
                showUserForgotError('Konfirmasi kata sandi tidak cocok.');
                return;
            }

            const btn = document.getElementById('btn-user-reset-submit');
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';

            try {
                const res = await fetch('{{ route("password.forgot.reset") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': USER_CSRF,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        email: userResetEmail,
                        otp,
                        password,
                        password_confirmation,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const errVals = data && data.errors ? Object.values(data.errors) : [];
                    const firstErr = errVals.length && Array.isArray(errVals[0]) ? errVals[0][0] : null;
                    showUserForgotError(firstErr || data.message || 'Reset kata sandi gagal.');
                    return;
                }
                closeUserForgotPasswordModal();
                switchAuthTab('login');
                const okBanner = document.getElementById('user-login-ajax-success');
                okBanner.textContent = data.message || 'Kata sandi berhasil diperbarui.';
                okBanner.style.display = 'block';
                document.getElementById('login-email-input').value = userResetEmail;
                const pwdInput = document.getElementById('login-password-input');
                pwdInput.value = '';
                pwdInput.focus();
            } catch (err) {
                showUserForgotError('Terjadi kesalahan koneksi. Coba lagi.');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Simpan Kata Sandi Baru';
            }
        }
    </script>
</body>
</html>

