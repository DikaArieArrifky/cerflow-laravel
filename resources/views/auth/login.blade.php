<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk ke CERFlow</title>
    <link rel="icon" href="{{ asset('cerflow.png') }}">
    <link rel="stylesheet" href="{{ asset('css/typography.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main>
        <form method="post" action="{{ route('login.post') }}">
            @csrf
            <h1>Masuk ke CERFlow</h1>
            <p>Gunakan akun guru atau siswa untuk masuk</p>

            @if ($errors->any())
                <div role="alert">
                    @if ($errors->has('username') && filled(old('username')) && !$errors->has('password'))
                        Nama pengguna atau kata sandi salah. Silakan coba lagi.
                    @else
                        Isi nama pengguna dan kata sandi untuk masuk.
                    @endif
                </div>
            @endif

            <label for="username">Nama pengguna</label>
            <input id="username" name="username" type="text" autocomplete="username" placeholder="Masukkan nama pengguna"
                   autocapitalize="none" spellcheck="false" value="{{ old('username') }}" required>

            <label for="password">Kata sandi</label>
            <div class="password">
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                <button type="button" aria-label="Tampilkan kata sandi" aria-controls="password" hidden>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                        <path d="M2 12Q12-3 22 12Q12 27 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                        <path class="slash" d="M3 3l18 18"/>
                    </svg>
                </button>
            </div>
            <button type="submit">Masuk</button>
        </form>
    </main>
    <aside aria-labelledby="example-title">
        <article>
            <div class="brand">
                <img src="{{ asset('cerflow.png') }}" alt="" width="28" height="28">
                CERFlow
            </div>
            <h2 id="example-title">Mengapa sendok logam terasa lebih dingin?</h2>
            <p>Contoh argumen ilmiah dengan metode CER</p>
            <div class="cer-steps">
                <details name="cer">
                    <summary>Klaim</summary>
                    <p>Sendok logam terasa lebih dingin daripada sendok kayu meski suhu keduanya sama.</p>
                </details>
                <details name="cer">
                    <summary>Bukti</summary>
                    <p>Setelah semalaman di ruangan yang sama, kedua sendok menunjukkan suhu yang sama pada termometer.</p>
                </details>
                <details name="cer">
                    <summary>Penalaran</summary>
                    <p>Logam menghantarkan panas lebih baik daripada kayu. Panas dari tangan yang lebih hangat berpindah lebih cepat ke logam sehingga kulit terasa lebih dingin.</p>
                </details>
            </div>
        </article>
    </aside>
    <script>
        const steps = document.querySelector('.cer-steps');
        let hoveredStep = null;

        function closeStep() {
            steps.querySelector('details[open]')?.removeAttribute('open');
        }

        // Only real pointer movement should switch cards when the layout shifts.
        steps.addEventListener('pointermove', event => {
            if (event.pointerType !== 'mouse') return;
            const step = event.target.closest('details');
            if (step && step !== hoveredStep) step.open = true;
            hoveredStep = step;
        });
        steps.addEventListener('pointerleave', event => {
            if (event.pointerType !== 'mouse') return;
            hoveredStep = null;
            closeStep();
        });
        steps.addEventListener('click', event => {
            if (event.pointerType === 'mouse' && event.target.closest('summary')) {
                event.preventDefault();
            }
        });
        steps.addEventListener('focusin', event => {
            if (event.target.matches('summary:focus-visible')) {
                event.target.closest('details').open = true;
            }
        });
        steps.addEventListener('focusout', event => {
            if (!steps.contains(event.relatedTarget) && !hoveredStep) closeStep();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeStep();
        });

        const password = document.querySelector('#password');
        const toggle = document.querySelector('.password button');
        const submit = document.querySelector('button[type="submit"]');
        toggle.hidden = false;

        function setVisibility(visible) {
            password.type = visible ? 'text' : 'password';
            toggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }

        toggle.addEventListener('click', () => setVisibility(password.type === 'password'));
        submit.form.addEventListener('submit', () => {
            setVisibility(false);
            submit.disabled = true;
            submit.textContent = 'Sedang masuk...';
        });
        window.addEventListener('pageshow', () => {
            setVisibility(false);
            submit.disabled = false;
            submit.textContent = 'Masuk';
        });
        window.sessionStorage.clear();
    </script>
</body>
</html>
