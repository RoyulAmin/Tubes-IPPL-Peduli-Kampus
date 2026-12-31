<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ComplaintTicket;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreComplaintTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ComplaintTicket::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $detailLokasi = $this->input('detail_lokasi', $this->input('lokasi'));

        $this->merge([
            'judul'         => is_string($this->input('judul')) ? trim(strip_tags($this->input('judul'))) : $this->input('judul'),
            'deskripsi'     => is_string($this->input('deskripsi')) ? trim(strip_tags($this->input('deskripsi'))) : $this->input('deskripsi'),
            'detail_lokasi' => is_string($detailLokasi) ? trim(strip_tags($detailLokasi)) : $detailLokasi,
            'is_anonymous'  => $this->boolean('is_anonymous') || $this->boolean('anonim'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kategori'      => ['nullable', 'integer', 'exists:categories,id'],
            'service_id'    => ['required', 'integer', 'exists:services,id'],
            'location_id'   => ['nullable', 'integer', 'exists:locations,id'],
            'detail_lokasi' => ['required_without:location_id', 'nullable', 'string', 'max:200'],
            'judul'         => ['required', 'string', 'max:150'],
            'deskripsi'     => ['required', 'string', 'min:10'],
            'prioritas'     => ['nullable', 'in:rendah,sedang,tinggi'],
            'is_anonymous'  => ['boolean'],
            'konfirmasi'    => $this->expectsJson() ? ['nullable', 'boolean'] : ['accepted'],
            'lampiran'      => ['nullable', 'array', 'max:5'],
            'lampiran.*'    => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('service_id')) {
                    return;
                }

                $serviceId = $this->integer('service_id');
                $service = Service::find($serviceId);

                if (!$service || !$service->is_active) {
                    $validator->errors()->add('service_id', 'Layanan pengaduan tidak aktif atau tidak ditemukan.');
                    return;
                }

                $kategoriId = $this->input('kategori');
                if ($kategoriId !== null && $kategoriId !== '' && (int) $service->category_id !== (int) $kategoriId) {
                    $validator->errors()->add('service_id', 'Sub-kategori layanan tidak sesuai dengan kategori yang dipilih.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_id.required'             => 'Sub-kategori layanan wajib dipilih.',
            'service_id.exists'               => 'Layanan yang dipilih tidak terdaftar.',
            'detail_lokasi.required_without'  => 'Lokasi kejadian wajib diisi.',
            'detail_lokasi.max'               => 'Lokasi kejadian maksimal 200 karakter.',
            'judul.required'                  => 'Judul pengaduan wajib diisi.',
            'judul.max'                       => 'Judul pengaduan maksimal 150 karakter.',
            'deskripsi.required'              => 'Deskripsi kendala wajib dijelaskan.',
            'deskripsi.min'                   => 'Deskripsi kendala minimal 10 karakter.',
            'konfirmasi.accepted'             => 'Anda harus menyetujui pernyataan kebenaran informasi.',
            'lampiran.max'                    => 'Maksimal 5 berkas lampiran per pengaduan.',
            'lampiran.*.mimes'                => 'Format lampiran harus berupa JPG, JPEG, PNG, atau PDF.',
            'lampiran.*.max'                  => 'Ukuran setiap berkas lampiran maksimal 5 MB.',
        ];
    }
}
