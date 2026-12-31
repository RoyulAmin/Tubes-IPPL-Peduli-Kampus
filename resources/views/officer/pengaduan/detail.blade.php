{{--
    Detail pengaduan + formulir pembaruan penanganan (petugas & Super Admin).
    Data dari OfficerComplaintController@show. Identitas pelapor dan log internal
    sudah difilter oleh controller sesuai policy (viewReporterIdentity, viewInternalLogs).

    Kontrak formulir (UpdateOfficerTicketRequest, PUT petugas.pengaduan.update):
        status (wajib), tanggapan (wajib, maks 2000), catatan_internal (maks 2000),
        lampiran[] (maks 5 berkas, JPG/JPEG/PNG/PDF, maks 5 MB).
--}}
@extends('layouts.app')

@section('title', 'Detail Pengaduan')

@section('content')
@php
    $p = (object) $pengaduan;
    $lampiran = collect($p->lampiran ?? [])->map(fn ($l) => (object) $l);
    $riwayat = collect($p->riwayat ?? [])->map(fn ($r) => (object) $r);
    $ai = $p->ai ?? null;

    // Pilihan status mengikuti TicketService::ALLOWED_TRANSITIONS (validasi akhir tetap di server).
    // Status mentah ($p->raw_status) dipakai bila disediakan controller; tanpa itu "selesai" tidak dapat
    // dibedakan dari "ditutup", sehingga opsi buka kembali / tutup permanen tidak ditampilkan.
    $rawStatus = $p->raw_status ?? null;
    if ($rawStatus !== null) {
        $labels = [
            'diajukan' => 'Menunggu', 'diverifikasi' => 'Ditinjau', 'diproses' => 'Diproses',
            'selesai' => 'Selesai', 'ditutup' => 'Ditutup permanen', 'ditolak' => 'Ditolak',
        ];
        $transitions = [
            'diajukan'     => ['diajukan', 'diverifikasi', 'diproses', 'ditolak'],
            'diverifikasi' => ['diverifikasi', 'diproses', 'ditolak'],
            'diproses'     => ['diproses', 'selesai', 'ditolak'],
            'selesai'      => ['selesai', 'diproses', 'ditutup'],
            'ditutup'      => ['ditutup'],
            'ditolak'      => ['ditolak'],
        ];
        $currentStatus = $rawStatus;
        if ($rawStatus === 'selesai') {
            $labels['diproses'] = 'Buka kembali (Diproses)';
        }
    } else {
        // Nilai "menunggu" dan "ditinjau" diterima server sebagai alias diajukan/diverifikasi.
        $labels = ['menunggu' => 'Menunggu', 'ditinjau' => 'Ditinjau', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
        $transitions = [
            'menunggu' => ['menunggu', 'ditinjau', 'diproses', 'ditolak'],
            'ditinjau' => ['ditinjau', 'diproses', 'ditolak'],
            'diproses' => ['diproses', 'selesai', 'ditolak'],
            'selesai'  => ['selesai', 'diproses'],
            'ditolak'  => ['ditolak'],
        ];
        $currentStatus = $p->status;
    }
    $opsiStatus = $transitions[$currentStatus] ?? array_keys($labels);
    $statusFinal = in_array($currentStatus, ['ditolak', 'ditutup'], true);
    $statusHint = match (true) {
        $currentStatus === 'ditolak' => 'Pengaduan sudah ditolak sehingga statusnya tidak dapat diubah lagi.',
        $currentStatus === 'ditutup' => 'Pengaduan sudah ditutup permanen sehingga statusnya tidak dapat diubah lagi.',
        $currentStatus === 'selesai' && $rawStatus !== null => 'Pilih "Buka kembali" bila penanganan perlu dilanjutkan, atau "Ditutup permanen" untuk mengakhiri tiket.',
        default => 'Hanya perubahan status yang diizinkan alur penanganan yang ditampilkan.',
    };

    // Opsi kategori aktif beserta layanan aktifnya untuk koreksi AI dan pengalihan.
    // Diharapkan dari controller sebagai $categories (Collection Category dengan relasi services).
    $kategoriOpsi = collect($categories ?? []);
    $categoryLabel = static fn ($category): string => $category?->kode === 'ANM' ? 'Lainnya (Anomali)' : ($category?->nama ?? 'Umum');

    // Tinjauan klasifikasi AI.
    $aiStatusMap = [
        'menunggu'  => ['Menunggu tinjauan', 'bg-slate-100 text-slate-700'],
        'sesuai'    => ['Sesuai', 'bg-success-subtle text-success-strong'],
        'dikoreksi' => ['Dikoreksi petugas', 'bg-warning-subtle text-warning-strong'],
    ];
    $aiReviewStatus = $ai->review_status ?? 'menunggu';
    $aiErrors = $errors->hasAny(['review_status', 'predicted_category_id', 'predicted_service_id', 'predicted_priority', 'ai']);
    $aiReviewMode = old('review_status', $aiErrors ? 'dikoreksi' : 'sesuai');
    $canCorrectAi = $kategoriOpsi->isNotEmpty();

    // Pengalihan divisi/layanan: tidak untuk tiket ditutup atau ditolak.
    $transferBlockedStatus = $rawStatus !== null
        ? in_array($rawStatus, ['ditutup', 'ditolak'], true)
        : in_array($p->status, ['ditolak', 'selesai'], true);
    $canTransfer = ! $transferBlockedStatus && $kategoriOpsi->isNotEmpty() && Route::has('petugas.pengaduan.transfer');
    $transferErrors = $errors->hasAny(['service_id', 'alasan']);
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <div>
        <a href="{{ route('petugas.pengaduan.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 -ml-2 text-sm font-semibold text-muted transition-colors duration-150 hover:bg-surface hover:text-ink">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke daftar
        </a>
    </div>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" title="Pembaruan belum tersimpan">
            <ul class="list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    {{-- Identitas tiket --}}
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $p->kode }}</span>
                <x-status-badge :status="$rawStatus ?? $p->status" />
            </div>
            @if ($canTransfer)
                <x-button variant="secondary" size="sm" icon="switch" data-dialog-open="dialog-alihkan" aria-haspopup="dialog">
                    Alihkan Divisi / Layanan
                </x-button>
            @endif
        </div>
        <h1 class="mt-3 text-2xl font-bold leading-tight tracking-tight break-words text-ink sm:text-[1.75rem]">{{ $p->judul }}</h1>

        <dl class="mt-5 grid gap-4 border-t border-line pt-5 text-sm sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Kategori</dt>
                <dd class="mt-1 font-medium text-ink">{{ $p->kategori }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Jenis layanan</dt>
                <dd class="mt-1 font-medium break-words text-ink">{{ $p->subkategori }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Dikirim</dt>
                <dd class="mt-1 font-medium text-ink">{{ $p->waktu }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Pelapor</dt>
                <dd class="mt-1 font-medium text-ink">
                    {{ $p->pelapor }}
                    @if (! empty($p->anonim))
                        <span class="mt-1 flex items-center gap-1 text-xs font-semibold text-slate-600">
                            <x-icon name="lock" class="h-3.5 w-3.5" /> Identitas dirahasiakan
                        </span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    <div class="grid items-start gap-6 lg:grid-cols-12 lg:gap-8">

        {{-- Kolom informasi --}}
        <div class="min-w-0 space-y-6 lg:col-span-7 xl:col-span-8">

            <section class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6" aria-labelledby="judul-uraian">
                <h2 id="judul-uraian" class="text-base font-bold text-ink">Uraian dari mahasiswa</h2>
                <dl class="mt-4 space-y-4">
                    <div>
                        <dt class="flex items-center gap-1.5 text-sm font-semibold text-muted"><x-icon name="map-pin" class="h-4 w-4" /> Lokasi kejadian</dt>
                        <dd class="mt-1 text-[15px] leading-relaxed break-words text-ink">{{ $p->lokasi }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-muted">Deskripsi</dt>
                        <dd class="mt-1 whitespace-pre-line text-[15px] leading-relaxed break-words text-ink">{{ $p->deskripsi }}</dd>
                    </div>
                </dl>
            </section>

            @if ($ai)
                @php [$aiStatusLabel, $aiStatusClass] = $aiStatusMap[$aiReviewStatus] ?? $aiStatusMap['menunggu']; @endphp
                <section class="rounded-2xl border border-info/20 bg-info-subtle/60 p-5 sm:p-6" aria-labelledby="judul-ai">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-surface text-info-strong shadow-card"><x-icon name="sparkles" class="h-5 w-5" /></span>
                            <div class="min-w-0">
                                <h2 id="judul-ai" class="text-base font-bold text-ink">Klasifikasi otomatis</h2>
                                <p class="mt-0.5 text-xs text-slate-700">Rekomendasi IndoBERT saat pengaduan dibuat. Bukan keputusan final.</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-semibold {{ $aiStatusClass }}">
                            <span class="sr-only">Status tinjauan: </span>{{ $aiStatusLabel }}
                        </span>
                    </div>
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs font-semibold text-muted">Kategori</dt><dd class="mt-0.5 font-medium text-ink">{{ $ai->kategori ?? '-' }}</dd></div>
                        <div><dt class="text-xs font-semibold text-muted">Layanan</dt><dd class="mt-0.5 font-medium break-words text-ink">{{ $ai->layanan ?? '-' }}</dd></div>
                        <div>
                            <dt class="text-xs font-semibold text-muted">Prioritas rekomendasi</dt>
                            <dd class="mt-0.5 flex flex-wrap items-center gap-2">
                                @if ($ai->prioritas)<x-priority-badge :priority="$ai->prioritas" />@else<span class="text-ink">-</span>@endif
                                @if ($ai->confidence !== null)
                                    <span class="text-xs text-muted">Tingkat keyakinan tercatat {{ $ai->confidence }}%</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if (Route::has('petugas.pengaduan.ai-review'))
                        <details class="group mt-5 rounded-xl border border-info/20 bg-surface" @if ($aiErrors || $aiReviewStatus === 'menunggu') open @endif>
                            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-4 py-2.5 text-sm font-semibold text-ink [&::-webkit-details-marker]:hidden">
                                {{ $aiReviewStatus === 'menunggu' ? 'Tinjau rekomendasi' : 'Ubah hasil tinjauan' }}
                                <x-icon name="chevron-down" class="h-4 w-4 text-muted transition-transform duration-150 group-open:rotate-180" />
                            </summary>
                            <form action="{{ route('petugas.pengaduan.ai-review', $p->kode) }}" method="POST" id="form-tinjau-ai"
                                  class="space-y-4 border-t border-line px-4 pb-4 pt-4" data-submit-once>
                                @csrf
                                @method('PATCH')

                                @if ($aiErrors)
                                    <x-alert type="error">Tinjauan belum tersimpan. {{ $errors->first('ai') }}</x-alert>
                                @endif

                                <fieldset>
                                    <legend class="text-sm font-semibold text-ink">Hasil tinjauan<span class="text-danger-strong" aria-hidden="true"> *</span></legend>
                                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                        <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-line px-3.5 py-3 text-sm has-[:checked]:border-brand has-[:checked]:bg-brand-subtle">
                                            <input type="radio" name="review_status" value="sesuai" class="mt-0.5 h-4 w-4 accent-brand" required @checked($aiReviewMode === 'sesuai' || ! $canCorrectAi)>
                                            <span><span class="block font-semibold text-ink">Sesuai</span><span class="block text-xs text-muted">Rekomendasi kategori, layanan, dan prioritas tepat.</span></span>
                                        </label>
                                        @if ($canCorrectAi)
                                            <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-line px-3.5 py-3 text-sm has-[:checked]:border-brand has-[:checked]:bg-brand-subtle">
                                                <input type="radio" name="review_status" value="dikoreksi" class="mt-0.5 h-4 w-4 accent-brand" @checked($aiReviewMode === 'dikoreksi')>
                                                <span><span class="block font-semibold text-ink">Perlu koreksi</span><span class="block text-xs text-muted">Catat klasifikasi yang benar sebagai umpan balik model.</span></span>
                                            </label>
                                        @endif
                                    </div>
                                    <x-form.error name="review_status" />
                                </fieldset>

                                @if ($canCorrectAi)
                                    <div class="space-y-4" data-show-when="review_status=dikoreksi" @if ($aiReviewMode !== 'dikoreksi') hidden @endif>
                                        <x-form.select name="predicted_category_id" label="Kategori yang benar" required :disabled="$aiReviewMode !== 'dikoreksi'">
                                            <option value="">Pilih kategori</option>
                                            @foreach ($kategoriOpsi as $category)
                                                <option value="{{ $category->id }}" @selected((string) old('predicted_category_id') === (string) $category->id)>{{ $categoryLabel($category) }}</option>
                                            @endforeach
                                        </x-form.select>
                                        <x-form.select name="predicted_service_id" label="Layanan yang benar" :disabled="$aiReviewMode !== 'dikoreksi'" data-filter-by="predicted_category_id"
                                                       hint="Opsional. Daftar mengikuti kategori yang dipilih.">
                                            <option value="">Tidak ditentukan</option>
                                            @foreach ($kategoriOpsi as $category)
                                                @foreach ($category->services ?? [] as $service)
                                                    <option value="{{ $service->id }}" data-parent="{{ $category->id }}" @selected((string) old('predicted_service_id') === (string) $service->id)>{{ $service->nama }}</option>
                                                @endforeach
                                            @endforeach
                                        </x-form.select>
                                        <x-form.select name="predicted_priority" label="Prioritas yang benar" required :disabled="$aiReviewMode !== 'dikoreksi'">
                                            <option value="">Pilih prioritas</option>
                                            @foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $value => $text)
                                                <option value="{{ $value }}" @selected(old('predicted_priority', $ai->prioritas) === $value)>{{ $text }}</option>
                                            @endforeach
                                        </x-form.select>
                                    </div>
                                @else
                                    <p class="text-xs leading-relaxed text-muted">Koreksi klasifikasi belum dapat dilakukan dari halaman ini karena daftar kategori tidak tersedia.</p>
                                @endif

                                <div class="flex justify-end">
                                    <x-button type="submit" icon="check" data-loading-text="Menyimpan...">Simpan Tinjauan</x-button>
                                </div>
                            </form>
                        </details>
                    @endif
                </section>
            @endif

            <section aria-labelledby="judul-lampiran">
                <h2 id="judul-lampiran" class="mb-3 text-base font-bold text-ink">Lampiran</h2>
                @if ($lampiran->isEmpty())
                    <x-empty-state title="Tidak ada lampiran" description="Belum ada berkas pada pengaduan ini." icon="paperclip" />
                @else
                    <ul class="grid gap-2.5 sm:grid-cols-2">
                        @foreach ($lampiran as $l)
                            <li class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3.5 shadow-card">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-[11px] font-bold text-slate-600">{{ strtok($l->tipe, ' ') }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink" title="{{ $l->nama }}">{{ $l->nama }}</p>
                                    <p class="text-xs text-muted">{{ $l->tipe }} &middot; {{ $l->ukuran }}</p>
                                </div>
                                <a href="{{ $l->url }}" target="_blank" rel="noopener"
                                   class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-muted transition-colors duration-150 hover:bg-canvas hover:text-brand"
                                   aria-label="Buka lampiran {{ $l->nama }} di tab baru">
                                    <x-icon name="external-link" class="h-4 w-4" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="judul-riwayat">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 id="judul-riwayat" class="text-base font-bold text-ink">Riwayat penanganan</h2>
                    <p class="flex items-center gap-1.5 text-xs text-muted"><x-icon name="lock" class="h-3.5 w-3.5" /> Catatan internal tidak terlihat oleh mahasiswa</p>
                </div>
                @if ($riwayat->isEmpty())
                    <x-empty-state title="Belum ada riwayat" description="Riwayat akan tercatat setelah ada pembaruan penanganan." icon="clock" />
                @else
                    <ol class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
                        @foreach ($riwayat as $r)
                            @php $internal = ! empty($r->is_internal); @endphp
                            <li class="relative flex gap-4 pb-6 last:pb-0">
                                @unless ($loop->last)
                                    <span class="absolute left-[11px] top-7 h-[calc(100%-1.5rem)] w-px bg-line" aria-hidden="true"></span>
                                @endunless
                                <span @class([
                                    'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full ring-4 ring-surface',
                                    'bg-slate-200 text-slate-600' => $internal,
                                    'bg-brand-subtle text-brand' => ! $internal,
                                ])>
                                    @if ($internal)
                                        <x-icon name="lock" class="h-3 w-3" />
                                    @else
                                        <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                                    @endif
                                </span>
                                <div @class(['min-w-0 flex-1', 'rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-2.5' => $internal])>
                                    <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                                        {{ $r->judul }}
                                        @if ($internal)
                                            <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[11px] font-semibold text-slate-700">Internal</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $r->jam }}</p>
                                    @if (($r->keterangan ?? '-') !== '-')
                                        <p class="mt-2 text-sm leading-relaxed break-words text-slate-700">{{ $r->keterangan }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- Panel pembaruan --}}
        <aside class="min-w-0 lg:sticky lg:top-6 lg:col-span-5 xl:col-span-4">
            <form id="form-pembaruan" action="{{ route('petugas.pengaduan.update', $p->kode) }}"
                  method="POST" enctype="multipart/form-data"
                  data-confirm-when="status=ditutup"
                  data-confirm-when-message="Tutup pengaduan ini secara permanen? Tiket yang ditutup tidak dapat dibuka kembali, diubah statusnya, atau dialihkan."
                  class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-raised sm:p-6">
                @csrf
                @method('PUT')

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ink">Perbarui penanganan</h2>
                        <p id="tanda-belum" class="mt-0.5 hidden text-xs font-semibold text-warning-strong" aria-live="polite">Ada perubahan yang belum disimpan.</p>
                    </div>
                    @env('local')
                        <button type="button" id="isi-contoh" class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-muted hover:bg-canvas hover:text-ink">Isi contoh (lokal)</button>
                    @endenv
                </div>

                <x-form.select name="status" label="Status" required
                               :hint="$statusHint">
                    @foreach ($opsiStatus as $key)
                        <option value="{{ $key }}" @selected(old('status', $currentStatus) === $key)>
                            {{ $labels[$key] }}{{ $key === $currentStatus ? ' (status saat ini)' : '' }}
                        </option>
                    @endforeach
                </x-form.select>

                @if (in_array('ditutup', $opsiStatus, true) && $currentStatus !== 'ditutup')
                    <div data-show-when="status=ditutup" @if (old('status') !== 'ditutup') hidden @endif>
                        <x-alert type="warning" title="Penutupan permanen">
                            Tiket yang ditutup tidak dapat dibuka kembali, diubah statusnya, maupun dialihkan. Anda akan diminta konfirmasi sebelum menyimpan.
                        </x-alert>
                    </div>
                @endif

                <x-form.textarea name="tanggapan" label="Tanggapan untuk mahasiswa" required rows="5" :maxlength="2000" counter
                                 placeholder="Tulis tanggapan atau tindak lanjut yang sudah dilakukan."
                                 hint="Tanggapan ini terlihat oleh mahasiswa pelapor." />

                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3.5">
                    <x-form.textarea name="catatan_internal" label="Catatan internal" rows="3" :maxlength="2000" counter
                                     placeholder="Opsional. Hanya terlihat oleh petugas dan Super Admin."
                                     hint="Tidak ditampilkan kepada mahasiswa." />
                </div>

                <div>
                    <p class="text-sm font-semibold text-ink">Lampiran hasil penanganan</p>
                    <p class="mt-0.5 text-xs text-muted">Opsional &middot; JPG, PNG, atau PDF &middot; maks. 5 MB &middot; maks. 5 berkas</p>
                    <input type="file" id="lampiran" name="lampiran[]" multiple accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="sr-only" tabindex="-1">
                    <ul id="daftar-lampiran" class="mt-3 space-y-2"></ul>
                    <x-button variant="secondary" id="tambah-lampiran" icon="paperclip" class="mt-3 w-full">Tambah lampiran</x-button>
                    <p id="lampiran-error" class="mt-2 hidden rounded-lg bg-danger-subtle px-3 py-2 text-sm text-danger-strong" role="alert"></p>
                    <x-form.error name="lampiran" />
                    <x-form.error name="lampiran.*" />
                </div>

                <div class="border-t border-line pt-5">
                    <x-button type="submit" size="lg" id="tombol-simpan" icon="check" class="w-full">Simpan Pembaruan</x-button>
                    <p class="mt-3 text-center text-xs text-muted">Mahasiswa akan menerima notifikasi setelah pembaruan disimpan.</p>
                </div>
            </form>
        </aside>
    </div>

    @if ($canTransfer)
        <x-dialog id="dialog-alihkan" title="Alihkan Divisi / Layanan" :autoopen="$transferErrors"
                  description="Saat ini: {{ $p->kategori }} - {{ $p->subkategori }}">
            <form action="{{ route('petugas.pengaduan.transfer', $p->kode) }}" method="POST" class="space-y-5" id="form-alihkan"
                  data-submit-once
                  data-confirm="Alihkan pengaduan ini ke layanan tujuan yang dipilih? Bila divisi berubah, penugasan petugas akan direset dan petugas divisi tujuan menerima notifikasi.">
                @csrf

                <x-form.select name="service_id" id="alihkan-service" label="Layanan tujuan" required
                               hint="Hanya layanan aktif yang dapat dipilih. Layanan dikelompokkan per divisi.">
                    <option value="">Pilih layanan tujuan</option>
                    @foreach ($kategoriOpsi as $category)
                        @if (count($category->services ?? []) > 0)
                            <optgroup label="{{ $categoryLabel($category) }}">
                                @foreach ($category->services as $service)
                                    @php $isCurrent = $service->nama === $p->subkategori && $categoryLabel($category) === $p->kategori; @endphp
                                    <option value="{{ $service->id }}" data-division="{{ $categoryLabel($category) }}"
                                            @disabled($isCurrent) @selected((string) old('service_id') === (string) $service->id)>
                                        {{ $service->nama }}{{ $isCurrent ? ' (layanan saat ini)' : '' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </x-form.select>

                <p id="ringkasan-alihkan" class="hidden rounded-xl bg-slate-50 px-3.5 py-3 text-sm text-slate-700" aria-live="polite"></p>

                <x-form.textarea name="alasan" id="alihkan-alasan" label="Alasan pengalihan" required rows="4" :maxlength="500" minlength="5" counter
                                 placeholder="Jelaskan mengapa pengaduan perlu ditangani divisi atau layanan lain."
                                 hint="5-500 karakter. Alasan tercatat pada riwayat publik dan dikirim ke mahasiswa." />

                <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" data-dialog-close>Batal</x-button>
                    <x-button type="submit" icon="switch" data-loading-text="Mengalihkan...">Alihkan Pengaduan</x-button>
                </div>
            </form>
        </x-dialog>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-pembaruan');
    const dirtyNote = document.getElementById('tanda-belum');
    const markDirty = () => dirtyNote.classList.remove('hidden');
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    // Lampiran hasil penanganan
    const input = document.getElementById('lampiran');
    const pick = document.getElementById('tambah-lampiran');
    const list = document.getElementById('daftar-lampiran');
    const errorBox = document.getElementById('lampiran-error');
    const MAX_FILES = 5, MAX_SIZE = 5 * 1024 * 1024, ALLOWED = ['jpg', 'jpeg', 'png', 'pdf'];
    let files = new DataTransfer();
    const extOf = f => (f.name.split('.').pop() || '').toLowerCase();
    const keyOf = f => [f.name, f.size, f.lastModified].join('|');
    const size = b => b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';

    function render() {
        list.replaceChildren();
        [...files.files].forEach((f, i) => {
            const li = document.createElement('li');
            li.className = 'flex items-center gap-3 rounded-xl border border-line bg-surface px-3 py-2';
            const meta = document.createElement('div');
            meta.className = 'min-w-0 flex-1';
            const name = document.createElement('p');
            name.className = 'truncate text-sm font-semibold text-ink';
            name.textContent = f.name;
            const info = document.createElement('p');
            info.className = 'text-xs text-muted';
            info.textContent = extOf(f).toUpperCase() + ' - ' + size(f.size) + ' - belum dikirim';
            meta.append(name, info);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-muted hover:bg-danger-subtle hover:text-danger-strong';
            remove.textContent = 'Hapus';
            remove.setAttribute('aria-label', 'Hapus ' + f.name);
            remove.addEventListener('click', () => {
                const next = new DataTransfer();
                [...files.files].forEach((x, j) => j !== i && next.items.add(x));
                files = next;
                input.files = files.files;
                render();
                pick.focus();
            });
            li.append(meta, remove);
            list.appendChild(li);
        });
    }

    pick.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
        const picked = [...input.files];
        const problems = [];
        const existing = new Set([...files.files].map(keyOf));
        picked.forEach(f => {
            if (existing.has(keyOf(f))) { problems.push(`"${f.name}" sudah dipilih.`); return; }
            if (!ALLOWED.includes(extOf(f))) { problems.push(`"${f.name}" ditolak: gunakan JPG, PNG, atau PDF.`); return; }
            if (f.size > MAX_SIZE) { problems.push(`"${f.name}" ditolak: ukuran melebihi 5 MB.`); return; }
            if (files.files.length >= MAX_FILES) { problems.push(`"${f.name}" tidak ditambahkan: maksimal ${MAX_FILES} berkas.`); return; }
            files.items.add(f);
            existing.add(keyOf(f));
        });
        input.files = files.files;
        errorBox.textContent = problems.join(' ');
        errorBox.classList.toggle('hidden', problems.length === 0);
        render();
    });

    // Cegah pengiriman ganda
    const submit = document.getElementById('tombol-simpan');
    let submitting = false;
    form.addEventListener('submit', (e) => {
        if (submitting) { e.preventDefault(); return; }
        submitting = true;
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        submit.lastChild.textContent = ' Menyimpan...';
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
        submit.removeAttribute('aria-busy');
        submit.lastChild.textContent = ' Simpan Pembaruan';
    });

    // Ringkasan divisi dan layanan tujuan pada dialog pengalihan.
    const transferSelect = document.getElementById('alihkan-service');
    const transferSummary = document.getElementById('ringkasan-alihkan');
    if (transferSelect && transferSummary) {
        const showSummary = () => {
            const option = transferSelect.selectedOptions[0];
            const valid = option && option.value !== '';
            transferSummary.classList.toggle('hidden', !valid);
            transferSummary.textContent = valid
                ? 'Tujuan: divisi ' + option.dataset.division + ', layanan ' + option.textContent.trim() + '.'
                : '';
        };
        transferSelect.addEventListener('change', showSummary);
        showSummary();
    }

    // Contoh pembaruan (hanya lingkungan lokal)
    const example = document.getElementById('isi-contoh');
    if (example) {
        example.addEventListener('click', () => {
            document.getElementById('tanggapan').value = 'Pemeriksaan sudah dilakukan dan perbaikan sedang dijadwalkan. Terima kasih atas laporannya.';
            document.getElementById('catatan_internal').value = 'Koordinasi dengan teknisi divisi.';
            markDirty();
        });
    }
});
</script>
@endpush
