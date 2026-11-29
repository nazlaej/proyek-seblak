<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#eaf4ec">
    <title>Masuk · Dapur · Warung Seblak Ngakak</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f2f6f1] p-4 text-[#243b2d] antialiased sm:p-7">
    <div class="mx-auto flex min-h-[calc(100vh-2rem)] max-w-6xl flex-col sm:min-h-[calc(100vh-3.5rem)]">
        <header class="flex items-center gap-4 rounded-2xl border border-white/80 bg-white/75 px-4 py-3 shadow-sm shadow-emerald-950/5 backdrop-blur-xl sm:px-6">
            <img src="{{ asset('images/brand/warung-seblak-ngakak.svg') }}" alt="Warung Seblak Ngakak" class="h-11 w-auto max-w-[11rem] sm:h-12">
            <span class="h-9 w-px bg-[#dce8dd]" aria-hidden="true"></span>
            <div>
                <p class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-[#63816d]">Layanan operasional</p>
                <p class="text-sm font-bold text-[#254b35]">Dapur</p>
            </div>
        </header>

        <main class="my-auto grid overflow-hidden rounded-[2rem] border border-white/80 bg-white/75 shadow-[0_28px_80px_rgba(42,74,51,0.12)] backdrop-blur-xl md:grid-cols-[1.05fr_0.95fr]">
            <section class="relative flex min-h-[25rem] flex-col justify-between overflow-hidden bg-gradient-to-br from-[#e3efe4] via-[#eef5ed] to-[#e4f2ee] p-7 sm:p-10" aria-labelledby="kitchenWelcome">
                <div class="absolute -right-16 -top-20 size-64 rounded-full border border-white/70" aria-hidden="true"></div>
                <div class="absolute -bottom-24 -left-12 size-72 rounded-full border border-white/70" aria-hidden="true"></div>
                <div class="relative z-10 flex items-center gap-3">
                    <span class="grid size-11 place-items-center rounded-2xl bg-white/80 text-xl shadow-sm" aria-hidden="true">🌿</span>
                    <p class="text-xs font-extrabold uppercase tracking-[0.18em] text-[#52705c]">PEDASNYA PAS, PELAYANANNYA GAS!</p>
                </div>
                <div class="relative z-10 grid justify-items-center gap-5 py-8 text-center">
                    <svg viewBox="0 0 320 230" class="w-full max-w-[18rem] drop-shadow-xl" role="img" aria-label="Ilustrasi koki dan peralatan dapur">
                        <path d="M57 189h206" stroke="#b9cdbb" stroke-width="8" stroke-linecap="round"/>
                        <path d="M103 99c0-22 18-40 40-40 7-22 39-27 52-7 24-7 45 12 43 35 15 7 20 29 7 41H106c-14-7-17-21-3-29Z" fill="#fffdf7" stroke="#789781" stroke-width="5" stroke-linejoin="round"/>
                        <path d="M119 111h101v21c0 26-21 47-47 47h-7c-26 0-47-21-47-47v-21Z" fill="#a9c8ad" stroke="#52705c" stroke-width="5"/>
                        <path d="M108 120h123M135 148c14 10 38 10 53 0" fill="none" stroke="#fffdf7" stroke-width="6" stroke-linecap="round"/>
                        <path d="M154 83c-8-12 11-15 4-28M182 83c-8-12 11-15 4-28" fill="none" stroke="#7aa286" stroke-width="5" stroke-linecap="round"/>
                        <circle cx="257" cy="71" r="19" fill="#d9e9d9"/><path d="M257 59v24M245 71h24" stroke="#64836d" stroke-width="4" stroke-linecap="round"/>
                        <path d="M67 76c14-10 24-10 37 0M61 91c9-6 17-6 26 0" fill="none" stroke="#f1bd81" stroke-width="5" stroke-linecap="round"/>
                    </svg>
                    <div class="max-w-md">
                        <h1 id="kitchenWelcome" class="text-3xl font-black tracking-tight text-[#254b35] sm:text-4xl">Satu mangkuk penuh rasa, setiap pesanan bikin bahagia!</h1>
                        <p class="mt-3 text-sm leading-6 text-[#5c7662]">Dari pilih topping sampai pesanan siap disajikan, semua jadi lebih praktis. Yuk, layani pelanggan dengan cepat dan bikin setiap mangkuk punya cerita!</p>
                    </div>
                </div>
                <p class="relative z-10 text-xs font-medium text-[#718a76]">Satu identitas hangat, alur kerja yang rapi.</p>
            </section>

            <section class="flex items-center justify-center p-6 sm:p-10" aria-label="Form masuk Dapur">
                <div class="w-full max-w-sm">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#718a76]">Selamat datang kembali</p>
                    <h2 class="mt-2 text-2xl font-black tracking-tight text-[#263d2e]">Masuk ke akun Dapur</h2>
                    <p class="mt-2 text-sm leading-6 text-[#718078]">Gunakan akun layanan Dapur yang diberikan pemilik.</p>

                    <form id="loginForm" class="mt-7 grid gap-5">
                        <label class="grid gap-2 text-sm font-semibold text-[#3a5542]">Email
                            <input required type="email" name="email" value="{{ old('email') }}" autocomplete="username" class="w-full rounded-xl border border-[#dce8dd] bg-[#fcfefb] px-4 py-3 text-[#243b2d] shadow-sm outline-none transition placeholder:text-[#9eafa1] focus:border-[#7da58a] focus:ring-4 focus:ring-[#9bc8a733]">
                        </label>
                        <label class="grid gap-2 text-sm font-semibold text-[#3a5542]">Kata sandi
                            <span class="relative block">
                                <input id="password" required type="password" name="password" autocomplete="current-password" class="w-full rounded-xl border border-[#dce8dd] bg-[#fcfefb] px-4 py-3 pr-24 text-[#243b2d] shadow-sm outline-none transition placeholder:text-[#9eafa1] focus:border-[#7da58a] focus:ring-4 focus:ring-[#9bc8a733]">
                                <button id="togglePassword" type="button" aria-pressed="false" class="absolute inset-y-1 right-1 rounded-lg px-3 text-xs font-bold text-[#52705c] transition hover:bg-[#eaf3eb] focus:outline-none focus:ring-2 focus:ring-[#7da58a]">Tampilkan</button>
                            </span>
                        </label>
                        <p id="loginMessage" class="error" role="alert" hidden></p>
                        <button id="loginButton" type="submit" class="rounded-xl bg-[#3f7752] px-5 py-3.5 font-bold text-white shadow-lg shadow-emerald-900/10 transition hover:bg-[#315f41] focus:outline-none focus:ring-4 focus:ring-[#8aba96]/40 disabled:cursor-wait disabled:opacity-60">
                            <span id="loginButtonLabel">Masuk ke Dapur</span>
                        </button>
                    </form>
                    <p class="mt-6 border-t border-[#edf2ec] pt-5 text-xs leading-5 text-[#87968a]">Akses ini khusus untuk petugas Dapur yang terdaftar.</p>
                </div>
            </section>
        </main>
    </div>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('togglePassword');
        passwordToggle.addEventListener('click', () => {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            passwordToggle.textContent = isVisible ? 'Tampilkan' : 'Sembunyikan';
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
        });
        document.getElementById('loginForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = document.getElementById('loginButton');
            const loginMessage = document.getElementById('loginMessage');
            button.disabled = true;
            document.getElementById('loginButtonLabel').textContent = 'Memeriksa…';
            loginMessage.hidden = true;
            loginMessage.textContent = '';
            try {
                const response = await fetch('{{ route('dapur.api.login') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        email: document.getElementById('email').value,
                        password: document.getElementById('password').value,
                    }),
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || 'Login gagal.');
                }
                localStorage.setItem('dapur_token', data.access_token);
                localStorage.setItem('dapur_user', JSON.stringify(data.user));
                window.location.href = '{{ route('dapur.dashboard') }}';
            } catch (error) {
                loginMessage.textContent = error.message;
                loginMessage.hidden = false;
            } finally {
                button.disabled = false;
                document.getElementById('loginButtonLabel').textContent = 'Masuk ke Dapur';
            }
        });
    </script>
</body>
</html>
