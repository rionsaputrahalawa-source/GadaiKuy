<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d1a2a">
    <meta name="description" content="Portal internal GadaiKuy untuk pengelolaan taksiran, transaksi, dan pelunasan gadai.">
    <title>Masuk ke Sistem · GadaiKuy</title>
    <link rel="icon" href="/assets/mark.svg" type="image/svg+xml">
    <link rel="preload" as="font" href="/assets/jakarta.woff2" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/login.css">
    <script src="/js/login.js" defer></script>
</head>
<body>
    <main class="entry">
        <section class="brand-panel" aria-labelledby="brand-title">
            <div class="brand-lockup"><img src="/assets/mark.svg" alt="" width="36" height="36"><span>Gadai<span class="kuy">Kuy</span></span></div>
            <div class="brand-body">
                <div class="hero-art"><img src="/assets/security-hero.webp" alt="Perisai kaca dengan tanda centang di atas podium bercahaya hijau" fetchpriority="high" width="1320" height="880"></div>
                <div class="brand-copy">
                    <div class="overline"><span></span> PORTAL OPERASIONAL</div>
                    <h1 id="brand-title">Sistem Manajemen<br><em>Taksiran &amp; Gadai Terpadu</em><span class="end-dot">.</span></h1>
                    <p>Kelola pengajuan, penaksiran, transaksi, dan pelunasan gadai dalam satu sistem yang terintegrasi.</p>
                    <ul class="benefits">
                        <li><span class="benefit-icon"><svg><use href="/assets/icons.svg#layers"/></svg></span><span>Manajemen<br>Terintegrasi</span></li>
                        <li><span class="benefit-icon"><svg><use href="/assets/icons.svg#pulse"/></svg></span><span>Monitoring<br>Real-Time</span></li>
                        <li><span class="benefit-icon"><svg><use href="/assets/icons.svg#users"/></svg></span><span>Akses Berdasarkan<br>Peran</span></li>
                    </ul>
                </div>
            </div>
            <footer class="brand-footer">© 2026 GadaiKuy. All rights reserved.</footer>
        </section>
        <section class="form-panel" aria-labelledby="login-title">
            <header class="top-nav">
                <div class="mobile-brand brand-lockup"><img src="/assets/mark.svg" alt="" width="32" height="32"><span>Gadai<span class="kuy">Kuy</span></span></div>
                <a class="back-link" href="/portal"><svg><use href="/assets/icons.svg#back"/></svg><span>Kembali ke Website GadaiKuy</span></a>
            </header>
            <div class="auth-block">
                <article class="auth-card">
                    <div class="access-line"><div class="key-icon"><svg><use href="/assets/icons.svg#enter"/></svg></div><span><i></i> AKSES INTERNAL</span></div>
                    <h2 id="login-title">Masuk ke Sistem</h2>
                    <p class="intro">Masukkan akun Anda untuk mengakses dashboard GadaiKuy.</p>
                    @if(session('status')) <div class="form-notice" role="status">{{ session('status') }}</div> @endif
                    <form method="post" action="/login" id="staff-login" novalidate>
                        @csrf
                        <div class="form-group">
                            <label for="identity">Email atau ID Pegawai</label>
                            <div class="field">
                                <svg><use href="/assets/icons.svg#user"/></svg>
                                <input id="identity" name="identity" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Masukkan email atau ID pegawai" value="{{ old('identity') }}" required aria-describedby="identity-error" @error('identity') aria-invalid="true" @enderror>
                            </div>
                            <span class="error" id="identity-error" aria-live="polite">@error('identity'){{ $message }}@enderror</span>
                        </div>
                        <div class="form-group password-group">
                            <label for="password">Kata Sandi</label>
                            <div class="field">
                                <svg><use href="/assets/icons.svg#lock"/></svg>
                                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required aria-describedby="password-error caps" @error('password') aria-invalid="true" @enderror>
                                <button type="button" class="eye" id="eye" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg><use href="/assets/icons.svg#eye"/></svg></button>
                            </div>
                            <span class="error" id="password-error" aria-live="polite">@error('password'){{ $message }}@enderror</span>
                            <span id="caps" class="caps" hidden>Caps Lock aktif</span>
                        </div>
                        <div class="options">
                            <label class="remember"><input type="checkbox" name="remember" value="1" id="remember"><span class="box"><svg><use href="/assets/icons.svg#check"/></svg></span>Ingat saya</label>
                            <a href="/lupa-kata-sandi">Lupa kata sandi?</a>
                        </div>
                        <button class="submit" type="submit"><span>Masuk ke Sistem</span><svg><use href="/assets/icons.svg#arrow"/></svg></button>
                    </form>
                    <div class="secure-line"><svg><use href="/assets/icons.svg#shield"/></svg>Akses khusus Admin dan Petugas Gadai</div>
                </article>
                <div class="support"><svg><use href="/assets/icons.svg#headset"/></svg><span>Butuh bantuan?</span> <a href="/bantuan">Hubungi Administrator</a></div>
                <div id="demo-access"></div>
            </div>
            <footer class="system-footer"><span><i></i> Sistem operasional</span><span class="version">Versi 1.0</span></footer>
        </section>
    </main>
</body>
</html>
