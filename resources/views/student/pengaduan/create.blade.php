@extends('layouts.app')

@section('title', 'Buat Pengaduan')

@section('content')
@php
    // Kontrak formulir (StoreComplaintTicketRequest):
    // judul (maks 150), lokasi -> detail_lokasi (maks 200), deskripsi (min 10), kategori, service_id,
    // lampiran[] (maks 5 berkas, JPG/JPEG/PNG/PDF, maks 5 MB), anonim, konfirmasi (wajib dicentang).
    $shortLabels = [
        'FAS' => 'Fasilitas',
        'IT'  => 'IT & Jaringan',
        'KBR' => 'Kebersihan',
        'KMN' => 'Keamanan',
        'AKD' => 'Akademik',
        'ANM' => 'Lainnya',
    ];
    $categoryIcons = [
        'FAS' => 'building',
        'IT'  => 'wifi',
        'KBR' => 'sparkles',
        'KMN' => 'shield-check',
        'AKD' => 'academic-cap',
        'ANM' => 'chat',
    ];

    $kategoriData = ($categories ?? collect())->mapWithKeys(function ($cat) use ($shortLabels) {
        $label = $shortLabels[$cat->kode] ?? $cat->nama;
        return [
            (string) $cat->id => [
                'id'       => $cat->id,
                'kode'     => $cat->kode,
                'label'    => $label,
                'nama'     => $cat->kode === 'ANM' ? 'Lainnya (di luar kategori standar)' : $cat->nama,
                'info'     => $cat->deskripsi ?? 'Pengaduan terkait ' . $label . '.',
                'services' => $cat->services->map(fn ($srv) => [
                    'id'          => $srv->id,
                    'nama'        => $srv->nama,
                    'persyaratan' => $srv->persyaratan,
                ])->values()->all(),
            ],
        ];
    })->all();

    $hasOld = session()->hasOldInput();
    $selectedKategori = (string) old('kategori', '');
    $selectedServices = $kategoriData[$selectedKategori]['services'] ?? [];
    $selectedServiceId = (string) old('service_id', '');
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Buat Pengaduan" description="Ceritakan kendala yang Anda alami. Laporan akan diteruskan ke divisi kampus yang berwenang.">
        <x-slot:actions>
            @env('local')
                <x-button variant="ghost" size="sm" id="isi-contoh" icon="document">Isi contoh (lokal)</x-button>
            @endenv
            <x-button variant="secondary" size="sm" :href="route('pengaduan.index')" icon="arrow-left">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" title="Periksa kembali isian formulir Anda">
            <ul class="list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <p class="mt-2 text-slate-700">Jika sebelumnya Anda memilih lampiran, silakan pilih ulang berkasnya.</p>
        </x-alert>
    @endif

    <form id="form-pengaduan" action="{{ route('pengaduan.store') }}" method="POST" enctype="multipart/form-data"
          class="grid items-start gap-6 lg:grid-cols-12 lg:gap-8">
        @csrf

        <div class="space-y-6 lg:col-span-7 xl:col-span-8">

            {{-- 1. Informasi pengaduan --}}
            <x-form-section step="1" title="Informasi pengaduan" description="Judul singkat dan uraian yang jelas membantu petugas memahami masalah lebih cepat.">
                <x-form.input name="judul" label="Judul pengaduan" required maxlength="150"
                              placeholder="Contoh: Wi-Fi kampus tidak stabil"
                              hint="Maksimal 150 karakter." />

                <x-form.textarea name="deskripsi" label="Deskripsi kendala" required rows="6" minlength="10"
                                 placeholder="Ceritakan apa yang terjadi, sejak kapan, dan siapa saja yang terdampak."
                                 hint="Minimal 10 karakter. Hindari menuliskan data pribadi orang lain." />
            </x-form-section>

            {{-- 2. Lokasi kejadian --}}
            <x-form-section step="2" title="Lokasi kejadian" description="Pilih dari daftar lokasi kampus atau tuliskan lokasi secara spesifik.">
                @php $lokasiError = $errors->has('detail_lokasi'); @endphp
                <div>
                    <label for="lokasi" class="block text-sm font-semibold text-ink">
                        Lokasi<span class="text-danger-strong" aria-hidden="true"> *</span>
                    </label>
                    <div class="relative mt-1.5">
                        <x-icon name="map-pin" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-muted" />
                        <input type="text" id="lokasi" name="lokasi" list="daftar-lokasi" required maxlength="200"
                               value="{{ old('lokasi', old('detail_lokasi')) }}"
                               placeholder="Contoh: Gedung A, lantai 3, ruang 3.04"
                               aria-describedby="lokasi-hint{{ $lokasiError ? ' detail_lokasi-error' : '' }}"
                               @if ($lokasiError) aria-invalid="true" @endif
                               @class([
                                   'block h-11 w-full rounded-lg border bg-surface pl-10 pr-3 text-sm text-ink placeholder:text-slate-400',
                                   'transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20',
                                   'border-line' => ! $lokasiError,
                                   'border-danger' => $lokasiError,
                               ])>
                        <datalist id="daftar-lokasi">
                            @foreach ($locations ?? [] as $loc)
                                <option value="{{ $loc->nama_lengkap }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <p id="lokasi-hint" class="mt-1.5 text-xs text-muted">Maksimal 200 karakter. Ketik untuk melihat saran lokasi.</p>
                    <x-form.error name="detail_lokasi" />
                </div>
            </x-form-section>

            {{-- 3. Kategori dan jenis layanan --}}
            <x-form-section step="3" title="Kategori dan jenis layanan" description="Pilih kategori yang paling sesuai. Anda dapat meminta saran otomatis berdasarkan judul dan deskripsi.">
                <div class="flex flex-col gap-3 rounded-xl border border-dashed border-brand/30 bg-brand-subtle/60 p-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="sparkles" class="mt-0.5 h-5 w-5 text-brand" />
                        <p class="text-sm text-slate-700">Saran kategori otomatis hanya membantu. Keputusan akhir tetap ada pada Anda.</p>
                    </div>
                    <x-button variant="secondary" size="sm" id="deteksi-ai" icon="sparkles" class="w-full sm:w-auto">Sarankan kategori</x-button>
                </div>

                <div id="ai-status" class="hidden" aria-live="polite"></div>

                <fieldset>
                    <legend class="text-sm font-semibold text-ink">Kategori<span class="text-danger-strong" aria-hidden="true"> *</span></legend>
                    <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        @foreach ($kategoriData as $key => $k)
                            <label class="group relative flex min-h-[4.5rem] cursor-pointer flex-col justify-center gap-1.5 rounded-xl border border-line bg-surface p-3 transition duration-150
                                          hover:border-slate-300 has-checked:border-brand has-checked:bg-brand-subtle has-checked:shadow-card
                                          has-focus-visible:ring-2 has-focus-visible:ring-brand/40">
                                <input type="radio" name="kategori" value="{{ $key }}" class="sr-only"
                                       @checked($selectedKategori === (string) $key) required>
                                <span class="flex items-center justify-between gap-2">
                                    <x-icon :name="$categoryIcons[$k['kode']] ?? 'document'" class="h-5 w-5 text-slate-400 group-has-checked:text-brand" />
                                    <x-icon name="check-circle" class="h-5 w-5 text-brand opacity-0 transition-opacity duration-150 group-has-checked:opacity-100" />
                                </span>
                                <span class="text-sm font-semibold leading-tight text-ink group-has-checked:text-brand-deep">{{ $k['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p id="kategori-info" class="mt-3 text-sm text-muted" aria-live="polite">
                        @if (isset($kategoriData[$selectedKategori]))
                            <span class="font-semibold text-ink">{{ $kategoriData[$selectedKategori]['nama'] }}.</span> {{ $kategoriData[$selectedKategori]['info'] }}
                        @else
                            Belum ada kategori yang dipilih.
                        @endif
                    </p>
                    <x-form.error name="kategori" />
                </fieldset>

                <x-form.select name="service_id" label="Jenis layanan" required
                               hint="Daftar jenis layanan menyesuaikan kategori yang dipilih.">
                    @if ($selectedServices === [])
                        <option value="" selected disabled>Pilih kategori terlebih dahulu</option>
                    @else
                        <option value="" disabled @selected($selectedServiceId === '')>Pilih jenis layanan</option>
                        @foreach ($selectedServices as $srv)
                            <option value="{{ $srv['id'] }}" @selected($selectedServiceId === (string) $srv['id'])>{{ $srv['nama'] }}</option>
                        @endforeach
                    @endif
                </x-form.select>
                <p id="service-persyaratan" class="-mt-3 hidden rounded-lg bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-700"></p>
            </x-form-section>
        </div>

        <div class="space-y-6 lg:sticky lg:top-6 lg:col-span-5 xl:col-span-4">

            {{-- 4. Lampiran pendukung --}}
            <x-form-section step="4" title="Lampiran pendukung" description="Opsional. Foto atau dokumen membantu petugas memverifikasi laporan.">
                <div id="zona-lampiran"
                     class="rounded-xl border-2 border-dashed border-line bg-slate-50/70 px-4 py-6 text-center transition-colors duration-150">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-surface text-brand shadow-card">
                        <x-icon name="upload" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-semibold text-ink">Seret berkas ke sini atau</p>
                    <x-button variant="secondary" size="sm" id="tambah-lampiran" class="mt-2">Pilih berkas</x-button>
                    <p class="mt-3 text-xs text-muted">JPG, PNG, atau PDF &middot; maks. 5 MB per berkas &middot; maks. 5 berkas</p>
                </div>
                <input type="file" id="lampiran" name="lampiran[]" multiple accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                       class="sr-only" tabindex="-1" aria-describedby="lampiran-status">

                <div class="flex items-center justify-between text-xs">
                    <span id="lampiran-status" class="text-muted" aria-live="polite">Belum ada berkas dipilih.</span>
                    <span id="lampiran-jumlah" class="font-semibold tabular-nums text-ink">0/5</span>
                </div>
                <ul id="daftar-lampiran" class="space-y-2"></ul>
                <p id="lampiran-error" class="hidden rounded-lg bg-danger-subtle px-3 py-2 text-sm text-danger-strong" role="alert"></p>
                <x-form.error name="lampiran" />
                <x-form.error name="lampiran.*" />
            </x-form-section>

            {{-- 5. Privasi dan konfirmasi --}}
            <x-form-section step="5" title="Privasi dan konfirmasi">
                <label for="anonim" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-3.5 transition-colors duration-150 has-checked:border-brand/40 has-checked:bg-brand-subtle/60">
                    <input type="checkbox" id="anonim" name="anonim" value="1" class="mt-0.5 h-4 w-4 shrink-0 accent-brand"
                           @checked($hasOld ? old('anonim') : true)>
                    <span>
                        <span class="block text-sm font-semibold text-ink">Rahasiakan identitas saya</span>
                        <span class="mt-1 block text-xs leading-relaxed text-muted">
                            Nama Anda tidak ditampilkan pada tampilan umum. Petugas divisi yang menangani dan Super Admin tetap dapat melihat identitas Anda untuk keperluan tindak lanjut.
                        </span>
                    </span>
                </label>

                <div>
                    @php $konfirmasiError = $errors->has('konfirmasi'); @endphp
                    <label for="konfirmasi" class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" id="konfirmasi" name="konfirmasi" value="1" required
                               class="mt-0.5 h-4 w-4 shrink-0 accent-brand"
                               @checked(old('konfirmasi'))
                               @if ($konfirmasiError) aria-invalid="true" aria-describedby="konfirmasi-error" @endif>
                        <span class="text-sm leading-relaxed text-ink">Saya menyatakan informasi yang saya sampaikan benar dan dapat dipertanggungjawabkan.<span class="text-danger-strong" aria-hidden="true"> *</span></span>
                    </label>
                    <x-form.error name="konfirmasi" />
                </div>

                <div class="border-t border-line pt-5">
                    <x-button type="submit" size="lg" id="tombol-kirim" icon="send" class="w-full">Kirim Pengaduan</x-button>
                    <p class="mt-3 text-center text-xs text-muted">Status laporan dapat dipantau di halaman Pengaduan Saya.</p>
                </div>
            </x-form-section>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const kategoriData = @json($kategoriData);
    const predictUrl = @json(route('pengaduan.predict'));
    const csrfToken = @json(csrf_token());

    const form = document.getElementById('form-pengaduan');
    const info = document.getElementById('kategori-info');
    const serviceSelect = document.getElementById('service_id');
    const persyaratan = document.getElementById('service-persyaratan');
    const judulInput = document.getElementById('judul');
    const deskripsiInput = document.getElementById('deskripsi');
    const aiStatus = document.getElementById('ai-status');
    const aiButton = document.getElementById('deteksi-ai');
    const radios = () => document.querySelectorAll('input[name="kategori"]');

    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; };

    // ---------- Kategori & jenis layanan ----------
    function updatePersyaratan() {
        const active = document.querySelector('input[name="kategori"]:checked');
        const services = active && kategoriData[active.value] ? kategoriData[active.value].services : [];
        const selected = services.find(s => String(s.id) === String(serviceSelect.value));
        const text = selected && selected.persyaratan ? 'Catatan layanan: ' + selected.persyaratan : '';
        persyaratan.textContent = text;
        persyaratan.classList.toggle('hidden', text === '');
    }

    function populateServices(categoryId, preferredServiceId = null) {
        const cat = kategoriData[String(categoryId)];
        if (!cat) return;

        info.replaceChildren(el('span', 'font-semibold text-ink', cat.nama + '. '), document.createTextNode(cat.info));
        serviceSelect.replaceChildren();
        const placeholder = el('option', '', 'Pilih jenis layanan');
        placeholder.value = '';
        placeholder.disabled = true;
        serviceSelect.appendChild(placeholder);

        (cat.services || []).forEach((srv) => {
            const opt = el('option', '', srv.nama);
            opt.value = srv.id;
            serviceSelect.appendChild(opt);
        });

        const match = preferredServiceId !== null
            ? [...serviceSelect.options].find(o => o.value === String(preferredServiceId))
            : null;
        if (match) {
            match.selected = true;
        } else if ((cat.services || []).length === 1) {
            serviceSelect.options[1].selected = true;
        } else {
            placeholder.selected = true;
        }
        updatePersyaratan();
    }

    function selectCategory(categoryId, serviceId = null) {
        const radio = document.querySelector(`input[name="kategori"][value="${CSS.escape(String(categoryId))}"]`);
        if (!radio) return false;
        radio.checked = true;
        populateServices(categoryId, serviceId);
        return true;
    }

    // ---------- Saran kategori otomatis ----------
    let manualOverride = !!document.querySelector('input[name="kategori"]:checked');
    let controller = null;
    let sequence = 0;
    let debounceTimer = null;

    const AI_STYLES = {
        loading:     ['border-line bg-slate-50 text-slate-700', 'arrow-path'],
        applied:     ['border-success/25 bg-success-subtle text-ink', 'check-circle'],
        suggested:   ['border-info/20 bg-info-subtle text-ink', 'light-bulb'],
        unavailable: ['border-warning/30 bg-warning-subtle text-ink', 'alert-circle'],
    };

    function setAiState(state, message, action = null) {
        if (state === 'idle') { aiStatus.className = 'hidden'; aiStatus.replaceChildren(); return; }
        const [cls] = AI_STYLES[state];
        aiStatus.className = 'flex flex-col gap-2 rounded-xl border px-3.5 py-3 text-sm sm:flex-row sm:items-center sm:justify-between ' + cls;
        const text = el('p', 'flex items-start gap-2 leading-relaxed');
        if (state === 'loading') {
            text.appendChild(el('span', 'mt-1 inline-block h-3 w-3 shrink-0 animate-spin rounded-full border-2 border-slate-400 border-t-transparent'));
        }
        text.appendChild(el('span', '', message));
        aiStatus.replaceChildren(text);
        if (action) {
            const btn = el('button', 'inline-flex h-9 shrink-0 items-center justify-center rounded-lg border border-line bg-surface px-3 text-sm font-semibold text-ink hover:bg-canvas', action.label);
            btn.type = 'button';
            btn.addEventListener('click', action.onClick);
            aiStatus.appendChild(btn);
        }
    }

    async function runPredict(force = false) {
        if (!force && manualOverride) return;

        const judul = judulInput.value.trim();
        const deskripsi = deskripsiInput.value.trim();
        if ((judul + ' ' + deskripsi).trim().length < 10) {
            if (force) setAiState('unavailable', 'Tuliskan judul dan deskripsi lebih lengkap agar saran kategori dapat dibuat.');
            return;
        }

        if (controller) controller.abort();
        controller = new AbortController();
        const mySequence = ++sequence;
        aiButton.disabled = true;
        setAiState('loading', 'Menganalisis judul dan deskripsi...');

        try {
            const res = await fetch(predictUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ judul, deskripsi }),
                signal: controller.signal,
            });
            if (mySequence !== sequence) return;
            if (!res.ok) throw new Error('HTTP ' + res.status);

            const json = await res.json();
            if (mySequence !== sequence) return;

            const data = json && json.status === 'success' ? json.data : null;
            const cat = data && data.category_id ? kategoriData[String(data.category_id)] : null;
            if (!cat) {
                setAiState('unavailable', 'Saran kategori otomatis belum tersedia saat ini. Silakan pilih kategori secara manual.');
                return;
            }

            const srv = (cat.services || []).find(s => String(s.id) === String(data.service_id));
            const label = cat.label + (srv ? ' - ' + srv.nama : '');

            if (force || !manualOverride) {
                selectCategory(data.category_id, data.service_id);
                setAiState('applied', 'Saran diterapkan: ' + label + '. Periksa kembali dan ubah jika kurang sesuai.');
            } else {
                setAiState('suggested', 'Saran kategori: ' + label + '.', {
                    label: 'Gunakan saran',
                    onClick: () => {
                        selectCategory(data.category_id, data.service_id);
                        setAiState('applied', 'Saran diterapkan: ' + label + '. Periksa kembali dan ubah jika kurang sesuai.');
                    },
                });
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            if (mySequence === sequence) {
                setAiState('unavailable', 'Saran kategori otomatis belum tersedia saat ini. Silakan pilih kategori secara manual.');
            }
        } finally {
            if (mySequence === sequence) aiButton.disabled = false;
        }
    }

    radios().forEach(r => r.addEventListener('change', (e) => {
        if (e.isTrusted) manualOverride = true;
        populateServices(r.value);
    }));
    serviceSelect.addEventListener('change', updatePersyaratan);

    const schedule = () => {
        if (manualOverride) return;
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => runPredict(false), 800);
    };
    judulInput.addEventListener('input', schedule);
    deskripsiInput.addEventListener('input', schedule);
    aiButton.addEventListener('click', () => runPredict(true));
    updatePersyaratan();

    // ---------- Lampiran ----------
    const fileInput = document.getElementById('lampiran');
    const pickButton = document.getElementById('tambah-lampiran');
    const zone = document.getElementById('zona-lampiran');
    const list = document.getElementById('daftar-lampiran');
    const errorBox = document.getElementById('lampiran-error');
    const statusText = document.getElementById('lampiran-status');
    const countText = document.getElementById('lampiran-jumlah');
    const MAX_FILES = 5;
    const MAX_SIZE = 5 * 1024 * 1024;
    const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'pdf'];
    let files = new DataTransfer();

    const formatSize = b => b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
    const extOf = f => (f.name.split('.').pop() || '').toLowerCase();
    const keyOf = f => [f.name, f.size, f.lastModified].join('|');

    function render() {
        list.replaceChildren();
        [...files.files].forEach((f, i) => {
            const li = el('li', 'flex items-center gap-3 rounded-xl border border-line bg-surface px-3 py-2.5');
            const badge = el('span', 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[11px] font-bold uppercase text-slate-600', extOf(f));
            const meta = el('div', 'min-w-0 flex-1');
            meta.append(el('p', 'truncate text-sm font-semibold text-ink', f.name), el('p', 'text-xs text-muted', formatSize(f.size) + ' - belum dikirim'));
            const remove = el('button', 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-danger-subtle hover:text-danger-strong');
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Hapus ' + f.name);
            remove.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12"/></svg>';
            remove.addEventListener('click', () => {
                const next = new DataTransfer();
                [...files.files].forEach((x, j) => j !== i && next.items.add(x));
                files = next;
                sync();
                pickButton.focus();
            });
            li.append(badge, meta, remove);
            list.appendChild(li);
        });
        const n = files.files.length;
        countText.textContent = n + '/' + MAX_FILES;
        statusText.textContent = n === 0 ? 'Belum ada berkas dipilih.' : n + ' berkas siap dikirim bersama pengaduan.';
    }

    function sync() { fileInput.files = files.files; render(); }

    function addFiles(incoming) {
        const problems = [];
        const existing = new Set([...files.files].map(keyOf));
        [...incoming].forEach(f => {
            if (existing.has(keyOf(f))) { problems.push(`"${f.name}" sudah dipilih.`); return; }
            if (!ALLOWED_EXT.includes(extOf(f))) { problems.push(`"${f.name}" ditolak: gunakan JPG, PNG, atau PDF.`); return; }
            if (f.size > MAX_SIZE) { problems.push(`"${f.name}" ditolak: ukuran melebihi 5 MB.`); return; }
            if (files.files.length >= MAX_FILES) { problems.push(`"${f.name}" tidak ditambahkan: maksimal ${MAX_FILES} berkas.`); return; }
            files.items.add(f);
            existing.add(keyOf(f));
        });
        errorBox.textContent = problems.join(' ');
        errorBox.classList.toggle('hidden', problems.length === 0);
        sync();
    }

    pickButton.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
        const picked = [...fileInput.files];
        fileInput.files = files.files;
        addFiles(picked);
    });
    ['dragenter', 'dragover'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); zone.classList.add('border-brand', 'bg-brand-subtle'); }));
    ['dragleave', 'drop'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); zone.classList.remove('border-brand', 'bg-brand-subtle'); }));
    zone.addEventListener('drop', e => { if (e.dataTransfer && e.dataTransfer.files.length) addFiles(e.dataTransfer.files); });

    // ---------- Cegah pengiriman ganda ----------
    const submitButton = document.getElementById('tombol-kirim');
    let submitting = false;
    form.addEventListener('submit', (e) => {
        if (submitting) { e.preventDefault(); return; }
        submitting = true;
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        submitButton.lastChild.textContent = ' Mengirim...';
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        submitButton.disabled = false;
        submitButton.removeAttribute('aria-busy');
        submitButton.lastChild.textContent = ' Kirim Pengaduan';
    });

    // ---------- Contoh pengisian (hanya lingkungan lokal) ----------
    const exampleButton = document.getElementById('isi-contoh');
    if (exampleButton) {
        exampleButton.addEventListener('click', () => {
            manualOverride = false;
            judulInput.value = 'Wi-Fi kampus tidak stabil';
            document.getElementById('lokasi').value = 'Gedung A, lantai 3, ruang 3.04';
            deskripsiInput.value = 'Koneksi Wi-Fi terputus setiap beberapa menit saat perkuliahan di lantai 3. '
                + 'Kendala terjadi sejak pukul 09.00 dan dialami beberapa mahasiswa. Mohon pemeriksaan jaringan di area ini.';
            runPredict(true);
        });
    }
});
</script>
@endpush
