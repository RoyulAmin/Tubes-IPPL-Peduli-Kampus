@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<div class="relative isolate flex min-h-dvh flex-col overflow-hidden bg-brand-mesh text-white">

    {{-- Cahaya lembut di belakang konten (dekoratif). --}}
    <div class="pointer-events-none absolute -right-32 top-16 -z-10 h-96 w-96 rounded-full bg-rose-300/25 blur-3xl lg:h-[34rem] lg:w-[34rem]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-40 -left-40 -z-10 h-[28rem] w-[28rem] rounded-full bg-rose-400/20 blur-3xl lg:h-[40rem] lg:w-[40rem]" aria-hidden="true"></div>

    <div class="on-brand mx-auto flex w-full max-w-7xl flex-1 flex-col px-4 pb-6 pt-8 sm:px-8 sm:pt-12 lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(400px,460px)] lg:items-center lg:gap-16 lg:px-12 lg:py-12 xl:gap-24 xl:px-16">

        {{-- Identitas & slogan --}}
        <section class="flex flex-col gap-6 lg:gap-10" aria-label="Tentang Telkomplain">
            <x-brand variant="auth" />

            <div>
                <p class="max-w-xl text-[2rem] font-bold leading-[1.15] tracking-tight sm:text-5xl lg:text-6xl lg:leading-[1.08] xl:text-[4.25rem]">
                    Suara Mahasiswa, Perubahan Nyata.
                </p>
                <p class="mt-4 hidden max-w-lg text-base leading-relaxed text-white/90 sm:block lg:mt-6 lg:text-lg">
                    Sampaikan kendala fasilitas dan layanan kampus, lalu pantau tindak lanjutnya hingga tuntas.
                </p>
            </div>

            <ul class="hidden gap-3 text-sm text-white lg:grid">
                <li class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><x-icon name="shield-check" class="h-4 w-4" /></span>
                    Identitas pelapor dapat disembunyikan dari tampilan umum.
                </li>
                <li class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><x-icon name="clock" class="h-4 w-4" /></span>
                    Status dan riwayat penanganan tercatat jelas.
                </li>
                <li class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><x-icon name="building" class="h-4 w-4" /></span>
                    Diteruskan langsung ke divisi kampus yang berwenang.
                </li>
            </ul>
        </section>

        {{-- Kartu masuk --}}
        <section class="mt-8 w-full sm:mx-auto sm:max-w-[460px] lg:mt-0" aria-labelledby="judul-masuk">
            <div class="rounded-3xl bg-white p-6 text-ink shadow-floating ring-1 ring-white/60 sm:p-8">
                <h1 id="judul-masuk" class="text-2xl font-bold tracking-tight text-ink">Selamat datang</h1>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Masuk untuk menyampaikan dan memantau laporan kampusmu.</p>

                <form action="{{ route('login.process') }}" method="POST" class="mt-7 space-y-5">
                    @csrf

                    <x-form.input
                        name="email"
                        type="email"
                        label="Email kampus"
                        required
                        autocomplete="username"
                        inputmode="email"
                        autocapitalize="none"
                        spellcheck="false"
                        hint="Contoh: nama@student.telkomuniversity.ac.id"
                        :autofocus="$errors->has('email') || ! $errors->any()"
                        size="lg"
                        :filled="true"
                    />

                    @php $passwordError = $errors->has('password'); @endphp
                    <div>
                        <label for="password" class="block text-sm font-semibold text-ink">
                            Password<span class="text-danger-strong" aria-hidden="true"> *</span>
                        </label>
                        <div class="relative mt-1.5">
                            <input type="password" id="password" name="password" required
                                   autocomplete="current-password"
                                   @if ($passwordError) aria-invalid="true" aria-describedby="password-error" autofocus @endif
                                   @class([
                                       'block h-12 w-full rounded-lg border bg-slate-50 pl-3 pr-12 text-sm text-ink',
                                       'transition-colors duration-150 focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/20',
                                       'border-line' => ! $passwordError,
                                       'border-danger' => $passwordError,
                                   ])>
                            <button type="button" id="toggle-password" hidden
                                    aria-controls="password" aria-pressed="false" aria-label="Tampilkan password"
                                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-lg text-muted transition-colors duration-150 hover:text-ink">
                                <x-icon name="eye" class="h-5 w-5" data-icon="show" />
                                <x-icon name="eye-off" class="hidden h-5 w-5" data-icon="hide" />
                            </button>
                        </div>
                        <x-form.error name="password" />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <label for="remember" class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink">
                            <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))
                                   class="h-4 w-4 rounded border-line accent-brand">
                            Ingat saya
                        </label>
                        <p class="text-sm text-muted">Lupa password? Hubungi administrator.</p>
                    </div>

                    <x-button type="submit" size="lg" class="w-full" icon="arrow-right" id="tombol-masuk">Masuk</x-button>
                </form>

                @if (Route::has('register'))
                    <p class="mt-6 text-center text-sm text-muted">
                        Mahasiswa belum punya akun?
                        <a href="{{ route('register') }}" class="font-semibold text-brand hover:text-brand-hover hover:underline">Daftar sekarang</a>
                    </p>
                @endif

                <p class="mt-4 flex items-start justify-center gap-2 text-center text-xs text-muted">
                    <x-icon name="shield-check" class="mt-px h-4 w-4" />
                    <span>Gunakan akun kampus untuk melanjutkan.</span>
                </p>

                @if (Route::has('feed.index'))
                    <p class="mt-3 text-center text-xs">
                        <a href="{{ route('feed.index') }}" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-muted hover:text-ink">
                            <x-icon name="newspaper" class="h-4 w-4" /> Lihat Feed Transparansi Publik
                        </a>
                    </p>
                @endif
            </div>
        </section>

        <p class="mt-8 text-center text-xs text-white/90 lg:col-span-2 lg:mt-0 lg:self-end">
            &copy; {{ date('Y') }} Telkomplain <span aria-hidden="true">&middot;</span> Layanan Pengaduan Kampus Telkom University Surabaya
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var button = document.getElementById('toggle-password');
        var input = document.getElementById('password');
        if (!button || !input) return;

        var show = button.querySelector('[data-icon="show"]');
        var hide = button.querySelector('[data-icon="hide"]');
        button.hidden = false;

        button.addEventListener('click', function () {
            var visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
            button.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
            show.classList.toggle('hidden', visible);
            hide.classList.toggle('hidden', !visible);
        });

        // Password dikembalikan ke mode tersembunyi saat formulir dikirim.
        input.form.addEventListener('submit', function () {
            input.type = 'password';
        });
    })();
</script>
@endpush
