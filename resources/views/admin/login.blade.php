<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Masuk Administrator — UMBFind</title>
    <meta name="description" content="Portal khusus administrator dan petugas pengelola FindUMB Universitas Mercu Buana.">
    <meta name="theme-color" content="#0c487b">

    <!-- Favicon -->
    <link rel="icon" type="image/webp" href="{{ asset('images/logo.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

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

        .auth-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border-radius: 26px;
            box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.08), 0 4px 12px rgba(15, 23, 42, 0.04);
            border: 1px solid #e2e8f0;
            padding: 2.25rem 1.85rem;
            box-sizing: border-box;
            transition: all 0.25s ease;
        }

        .auth-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .auth-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 1.35rem;
            font-weight: 800;
            color: #0b192c;
            margin: 0 0 0.35rem 0;
            letter-spacing: -0.02em;
        }

        .auth-subtitle {
            font-size: 0.825rem;
            color: #64748b;
            margin: 0;
            line-height: 1.45;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 0.95rem;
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

        .auth-extras-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.8rem;
        }

        .auth-remember-label {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: #64748b;
            cursor: pointer;
            user-select: none;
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
            background: none;
            border: none;
            padding: 0;
            color: #1572b8;
            font-size: 0.8rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .auth-forgot-link:hover {
            color: #0c487b;
            text-decoration: underline;
        }

        .auth-btn-primary {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 12px;
            background: #1572b8;
            color: #ffffff;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 14px rgba(21, 114, 184, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 0.45rem;
        }

        .auth-btn-primary:hover {
            background: #0c487b;
            box-shadow: 0 6px 18px rgba(12, 72, 123, 0.35);
            transform: translateY(-1px);
        }

        .auth-btn-primary:active {
            transform: translateY(0);
        }

        .auth-btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none !important;
        }

        .auth-alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 0.75rem 0.95rem;
            border-radius: 12px;
            font-size: 0.785rem;
            margin-bottom: 1rem;
            line-height: 1.45;
        }

        .auth-alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 0.75rem 0.95rem;
            border-radius: 12px;
            font-size: 0.785rem;
            margin-bottom: 1rem;
            line-height: 1.45;
        }

        .auth-foot {
            text-align: center;
            margin-top: 1.35rem;
            font-size: 0.8rem;
        }

        .auth-foot a {
            color: #1572b8;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.825rem;
            transition: color 0.15s ease, text-decoration 0.15s ease;
        }

        .auth-foot a:hover {
            color: #0c487b;
            text-decoration: underline;
        }

        /* Modal Styles */
        .auth-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .auth-modal-card {
            background: #ffffff;
            border-radius: 20px;
            width: 100%;
            max-width: 400px;
            padding: 1.75rem 1.5rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
            box-sizing: border-box;
            animation: modalFadeIn 0.2s ease-out;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.96); }
            to { opacity: 1; transform: scale(1); }
        }

        .auth-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.85rem;
        }

        .auth-modal-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: #0b192c;
            margin: 0;
            letter-spacing: -0.01em;
        }

        .auth-modal-close {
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

        .auth-modal-close:hover {
            color: #0f172a;
        }

        .auth-modal-desc {
            font-size: 0.815rem;
            color: #64748b;
            line-height: 1.45;
            margin: 0 0 1.1rem 0;
        }
    </style>
</head>
<body>

    <div class="auth-card">
        
        <div class="auth-brand">
            <h1 class="auth-title">Masuk Administrator</h1>
            <p class="auth-subtitle">Portal khusus staf biro &amp; petugas pengelola FindUMB.</p>
        </div>

        @if (session('status'))
            <div class="auth-alert-success" role="alert">
                {{ session('status') }}
            </div>
        @endif

        <div id="admin-login-ajax-success" class="auth-alert-success" style="display: none;" role="alert"></div>

        @if ($errors->any())
            <div class="auth-alert-error" role="alert">
                <ul style="margin: 0; padding-left: 1.1rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}" class="auth-form" id="admin-login-form">
            @csrf

            <!-- Email Admin -->
            <div class="auth-input-group">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <input type="email" 
                       name="email" 
                       id="admin-email-input"
                       value="{{ old('email') }}" 
                       class="auth-input" 
                       placeholder="Masukkan email administrator" 
                       required 
                       autofocus 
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
                       id="admin-password-input" 
                       class="auth-input has-toggle" 
                       placeholder="Masukkan kata sandi" 
                       required 
                       autocomplete="current-password">
                <button type="button" 
                        class="auth-password-toggle" 
                        onclick="toggleAdminPassword()" 
                        title="Tampilkan / Sembunyikan Kata Sandi"
                        aria-label="Tampilkan / Sembunyikan Kata Sandi">
                    <svg id="admin-eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <div class="auth-extras-row">
                <label class="auth-remember-label">
                    <input type="checkbox" name="remember" class="auth-remember-input" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>
                <button type="button" class="auth-forgot-link" onclick="openAdminForgotPasswordModal()">Lupa Password?</button>
            </div>

            <button type="submit" class="auth-btn-primary" id="btn-admin-submit">
                <span>Masuk ke Dashboard</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </form>

        <p class="auth-foot">
            <a href="{{ route('home') }}">Kembali ke Beranda Sivitas</a>
        </p>

    </div>

    <!-- =========================================================================
         Modal Lupa Password Administrator (Alur Validasi OTP Stepped)
         ========================================================================= -->
    <div id="modal-admin-forgot" class="auth-modal-overlay" style="display: none;">
        <div class="auth-modal-card">
            <div class="auth-modal-header">
                <h2 class="auth-modal-title" id="forgot-modal-title">Lupa Kata Sandi</h2>
                <button type="button" class="auth-modal-close" onclick="closeAdminForgotPasswordModal()" aria-label="Tutup Modal">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div id="forgot-alert-error" class="auth-alert-error" style="display: none; margin-bottom: 0.85rem;"></div>

            <!-- Tahap 1: Pengisian Email Administrator -->
            <div id="forgot-step-1">
                <p class="auth-modal-desc">
                    Masukkan email administrator terdaftar Anda. Sistem akan mengirimkan 6 digit kode OTP validasi pemulihan.
                </p>
                <form id="forgot-email-form" onsubmit="handleSendResetOtp(event)" style="display: flex; flex-direction: column; gap: 0.95rem;">
                    <div class="auth-input-group">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <input type="email" 
                               id="forgot-input-email" 
                               class="auth-input" 
                               placeholder="Contoh: admin@mercubuana.ac.id" 
                               required 
                               autocomplete="email">
                    </div>
                    <button type="submit" class="auth-btn-primary" id="btn-send-otp">
                        <span id="btn-send-otp-text">Kirim Kode OTP</span>
                    </button>
                </form>
            </div>

            <!-- Tahap 2: Pengisian Kode OTP & Reset Kata Sandi Baru -->
            <div id="forgot-step-2" style="display: none;">
                <p class="auth-modal-desc">
                    Masukkan 6 digit kode OTP yang dikirimkan ke: <br>
                    <strong id="forgot-target-email" style="color: #0c487b; word-break: break-all;"></strong>
                </p>
                <form id="forgot-reset-form" onsubmit="handleVerifyResetPassword(event)" style="display: flex; flex-direction: column; gap: 0.85rem;">
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.35rem; text-align: left;">Kode OTP (6 Digit)</label>
                        <input type="text" 
                               id="forgot-input-otp" 
                               class="auth-input" 
                               placeholder="123456" 
                               maxlength="6" 
                               required 
                               pattern="[0-9]{6}"
                               inputmode="numeric"
                               style="text-align: center; letter-spacing: 0.35em; font-size: 1.15rem; font-weight: 700;">
                    </div>

                    <div class="auth-input-group">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" 
                               id="forgot-input-password" 
                               class="auth-input" 
                               placeholder="Kata sandi baru (min. 8 karakter)" 
                               required 
                               minlength="8" 
                               autocomplete="new-password">
                    </div>

                    <div class="auth-input-group">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" 
                               id="forgot-input-password-confirmation" 
                               class="auth-input" 
                               placeholder="Ulangi kata sandi baru" 
                               required 
                               minlength="8" 
                               autocomplete="new-password">
                    </div>

                    <button type="submit" class="auth-btn-primary" id="btn-submit-reset">
                        <span id="btn-submit-reset-text">Simpan Kata Sandi Baru</span>
                    </button>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem; font-size: 0.775rem;">
                        <button type="button" onclick="resendResetOtp()" id="btn-resend-otp" style="background: none; border: none; color: #1572b8; cursor: pointer; padding: 0; font-size: 0.775rem; font-weight: 600;">
                            Kirim Ulang OTP
                        </button>
                        <button type="button" onclick="backToStep1()" style="background: none; border: none; color: #64748b; cursor: pointer; padding: 0; font-size: 0.775rem;">
                            Ganti Email
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const CSRF_TOKEN = '{{ csrf_token() }}';
        let currentResetEmail = '';
        let resendTimerInterval = null;

        function toggleAdminPassword() {
            const input = document.getElementById('admin-password-input');
            const icon = document.getElementById('admin-eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                input.type = 'password';
                icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }

        function openAdminForgotPasswordModal() {
            const loginEmail = document.getElementById('admin-email-input').value.trim();
            if (loginEmail) {
                document.getElementById('forgot-input-email').value = loginEmail;
            }
            hideForgotError();
            backToStep1();
            document.getElementById('modal-admin-forgot').style.display = 'flex';
        }

        function closeAdminForgotPasswordModal() {
            document.getElementById('modal-admin-forgot').style.display = 'none';
            if (resendTimerInterval) clearInterval(resendTimerInterval);
        }

        function showForgotError(message) {
            const el = document.getElementById('forgot-alert-error');
            el.textContent = message;
            el.style.display = 'block';
        }

        function hideForgotError() {
            const el = document.getElementById('forgot-alert-error');
            el.textContent = '';
            el.style.display = 'none';
        }

        function backToStep1() {
            hideForgotError();
            document.getElementById('forgot-step-1').style.display = 'block';
            document.getElementById('forgot-step-2').style.display = 'none';
            document.getElementById('forgot-modal-title').textContent = 'Lupa Kata Sandi';
            if (resendTimerInterval) clearInterval(resendTimerInterval);
        }

        async function handleSendResetOtp(e) {
            e.preventDefault();
            hideForgotError();

            const emailInput = document.getElementById('forgot-input-email');
            const email = emailInput.value.trim();
            if (!email) return;

            const btn = document.getElementById('btn-send-otp');
            const btnText = document.getElementById('btn-send-otp-text');
            btn.disabled = true;
            btnText.textContent = 'Mengirim kode OTP...';

            try {
                const response = await fetch('{{ route("admin.forgot.otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ email: email })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    showForgotError(data.message || 'Gagal mengirim kode OTP. Pastikan email terdaftar sebagai admin.');
                    return;
                }

                currentResetEmail = email;
                document.getElementById('forgot-target-email').textContent = email;
                document.getElementById('forgot-step-1').style.display = 'none';
                document.getElementById('forgot-step-2').style.display = 'block';
                document.getElementById('forgot-modal-title').textContent = 'Verifikasi OTP & Reset Sandi';
                document.getElementById('forgot-input-otp').value = '';
                document.getElementById('forgot-input-otp').focus();
                startResendTimer(60);

            } catch (err) {
                showForgotError('Terjadi kesalahan koneksi. Silakan coba lagi.');
            } finally {
                btn.disabled = false;
                btnText.textContent = 'Kirim Kode OTP';
            }
        }

        async function handleVerifyResetPassword(e) {
            e.preventDefault();
            hideForgotError();

            const otp = document.getElementById('forgot-input-otp').value.trim();
            const password = document.getElementById('forgot-input-password').value;
            const password_confirmation = document.getElementById('forgot-input-password-confirmation').value;

            if (password !== password_confirmation) {
                showForgotError('Konfirmasi kata sandi baru tidak cocok.');
                return;
            }

            const btn = document.getElementById('btn-submit-reset');
            const btnText = document.getElementById('btn-submit-reset-text');
            btn.disabled = true;
            btnText.textContent = 'Memverifikasi...';

            try {
                const response = await fetch('{{ route("admin.forgot.reset") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        email: currentResetEmail,
                        otp: otp,
                        password: password,
                        password_confirmation: password_confirmation
                    })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    showForgotError(data.message || 'Verifikasi OTP gagal atau telah kedaluwarsa.');
                    return;
                }

                closeAdminForgotPasswordModal();

                // Tampilkan banner sukses di login form
                const successBanner = document.getElementById('admin-login-ajax-success');
                successBanner.textContent = data.message || 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru.';
                successBanner.style.display = 'block';

                // Isi otomatis email ke input form login
                document.getElementById('admin-email-input').value = currentResetEmail;
                const pwdInput = document.getElementById('admin-password-input');
                pwdInput.value = '';
                pwdInput.focus();

            } catch (err) {
                showForgotError('Terjadi kesalahan sistem saat mereset kata sandi.');
            } finally {
                btn.disabled = false;
                btnText.textContent = 'Simpan Kata Sandi Baru';
            }
        }

        function startResendTimer(seconds) {
            const btn = document.getElementById('btn-resend-otp');
            btn.disabled = true;
            let remaining = seconds;
            btn.textContent = `Kirim Ulang (${remaining}s)`;
            btn.style.color = '#94a3b8';

            if (resendTimerInterval) clearInterval(resendTimerInterval);

            resendTimerInterval = setInterval(() => {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(resendTimerInterval);
                    btn.disabled = false;
                    btn.textContent = 'Kirim Ulang OTP';
                    btn.style.color = '#1572b8';
                } else {
                    btn.textContent = `Kirim Ulang (${remaining}s)`;
                }
            }, 1000);
        }

        async function resendResetOtp() {
            if (!currentResetEmail) return;
            const btn = document.getElementById('btn-resend-otp');
            if (btn.disabled) return;

            hideForgotError();
            btn.disabled = true;
            btn.textContent = 'Mengirim...';

            try {
                const response = await fetch('{{ route("admin.forgot.otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ email: currentResetEmail })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    showForgotError(data.message || 'Gagal mengirim ulang OTP.');
                    btn.disabled = false;
                    btn.textContent = 'Kirim Ulang OTP';
                    return;
                }

                startResendTimer(60);
            } catch (err) {
                showForgotError('Gagal menghubungkan ke server.');
                btn.disabled = false;
                btn.textContent = 'Kirim Ulang OTP';
            }
        }
    </script>
</body>
</html>
