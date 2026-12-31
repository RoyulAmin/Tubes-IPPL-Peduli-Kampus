{{--
    Registrasi akun mahasiswa (AuthController@register, RegisterStudentRequest).

    Kontrak formulir (POST register.process):
        nama (wajib, 3-100), email (wajib, domain @student.telkomuniversity.ac.id, maks 100),
        nim_nip (wajib, maks 30, huruf/angka/tanda hubung), no_hp (opsional, 8-20 digit/+/-/spasi),
        password (wajib, min 8, confirmed), password_confirmation.
    Password tidak pernah diisi ulang dari old().
--}}
@extends('layouts.auth')

@section('title', 'Daftar Akun Mahasiswa')

@section('content')
<div class="relative isolate flex min-h-dvh flex-col overflow-x-hidden bg-brand-mesh text-white">

    <div class="pointer-events-none absolute -right-32 top-16 -z-10 h-96 w-96 rounded-full bg-rose-300/25 blur-3xl lg:h-[34rem] lg:w-[34rem]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-40 -left-40 -z-10 h-[28rem] w-[28rem] rounded-full bg-rose-400/20 blur-3xl lg:h-[40rem] lg:w-[40rem]" aria-hidden="true"></div>

    <div class="on-brand mx-auto flex w-full max-w-7xl flex-1 flex-col px-4 pb-6 pt-8 sm:px-8 sm:pt-12 lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(420px,500px)] lg:items-center lg:gap-16 lg:px-12 lg:py-12 xl:gap-24 xl:px-16">

        <section class="flex flex-col gap-6 lg:gap-10" aria-label="Tentang Telkomplain">
            <x-brand variant="auth" :href="route('login')" />

            <div>
                <p class="max-w-xl text-[2rem] font-bold leading-[1.15] tracking-tight sm:text-5xl lg:text-6xl lg:leading-[1.08]">
                    Bergabung dan sampaikan suaramu.
                </p>
                <p class="mt-4 hidden max-w-lg text-base leading-relaxed text-white/90 sm:block lg:mt-6 lg:text-lg">
                    Akun mahasiswa digunakan untuk mengirim pengaduan, memantau tindak lanjut, dan menerima notifikasi penanganan.
                </p>
            </div>

            <ul class="hidden gap-3 text-sm text-white lg:grid">
                <li class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><x-icon name="academic-cap" class="h-4 w-4" /></span>
                    Khusus mahasiswa dengan email @student.telkomuniversity.ac.id.
                </li>
                <li class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><x-icon name="shield-check" class="h-4 w-4" /></span>
                    Identitas pelapor dapat disembunyikan dari tampilan umum.
                </li>
            </ul>
        </section>

        <section class="mt-8 w-full sm:mx-auto sm:max-w-[500px] lg:mt-0" aria-labelledby="judul-daftar">
            <div class="rounded-3xl bg-white p-6 text-ink shadow-floating ring-1 ring-white/60 sm:p-8">
                <h1 id="judul-daftar" class="text-2xl font-bold tracking-tight text-ink">Daftar akun mahasiswa</h1>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">
                    Isian bertanda <span class="text-danger-strong" aria-hidden="true">*</span><span class="sr-only">bintang</span> wajib diisi.
                </p>

                @if ($errors->any())
                    <x-alert type="error" class="mt-5" title="Registrasi belum berhasil">
                        Periksa kembali isian yang ditandai di bawah.
                    </x-alert>
                @endif

                <form action="{{ route('register.process') }}" method="POST" class="mt-6 space-y-5" novalidate
                      data-submit-once id="form-registrasi">
                    @csrf

                    <x-form.input name="nama" label="Nama lengkap" required maxlength="100" minlength="3"
                                  autocomplete="name" :autofocus="! $errors->any() || $errors->has('nama')"
                                  size="lg" :filled="true" />

                    <x-form.input name="email" type="email" label="Email mahasiswa" required maxlength="100"
                                  autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false"
                                  hint="Wajib menggunakan domain @student.telkomuniversity.ac.id"
                                  placeholder="nama@student.telkomuniversity.ac.id"
                                  pattern="^[^@\s]+@student\.telkomuniversity\.ac\.id$"
                                  :autofocus="$errors->has('email') && ! $errors->has('nama')"
                                  size="lg" :filled="true" />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-form.input name="nim_nip" label="NIM" required maxlength="30"
                                      autocomplete="off" inputmode="numeric" autocapitalize="characters" spellcheck="false"
                                      pattern="[A-Za-z0-9\-]+" hint="Huruf, angka, atau tanda hubung."
                                      size="lg" :filled="true" />

                        <x-form.input name="no_hp" type="tel" label="Nomor HP" maxlength="20"
                                      autocomplete="tel" inputmode="tel" pattern="[0-9+\-\s]{8,20}"
                                      hint="Opsional. Contoh: 081234567890" placeholder="08xxxxxxxxxx"
                                      size="lg" :filled="true" />
                    </div>

                    <x-form.password name="password" label="Password" required minlength="8"
                                     autocomplete="new-password" hint="Minimal 8 karakter."
                                     size="lg" :filled="true" />

                    <x-form.password name="password_confirmation" label="Konfirmasi password" required minlength="8"
                                     autocomplete="new-password" size="lg" :filled="true" />

                    <x-button type="submit" size="lg" class="w-full" icon="user-add" data-loading-text="Memproses pendaftaran...">
                        Daftar
                    </x-button>
                </form>

                <p class="mt-6 text-center text-sm text-muted">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-semibold text-brand hover:text-brand-hover hover:underline">Masuk di sini</a>
                </p>
            </div>
        </section>

        <p class="mt-8 text-center text-xs text-white/90 lg:col-span-2 lg:mt-0 lg:self-end">
            &copy; {{ date('Y') }} Telkomplain <span aria-hidden="true">&middot;</span> Layanan Pengaduan Kampus Telkom University Surabaya
        </p>
    </div>
</div>
@endsection
