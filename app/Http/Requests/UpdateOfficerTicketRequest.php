<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ComplaintTicket;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateOfficerTicketRequest extends FormRequest
{
    private const STATUS_ALIASES = [
        'menunggu' => 'diajukan',
        'ditinjau' => 'diverifikasi',
    ];

    public function authorize(): bool
    {
        $ticket = $this->resolveRouteTicket();

        return $ticket !== null && ($this->user()?->can('updateStatus', $ticket) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $rawStatus = strtolower(trim((string) $this->input('status', '')));
        $normalizedStatus = self::STATUS_ALIASES[$rawStatus] ?? $rawStatus;

        $tanggapan = $this->input('tanggapan', $this->input('catatan'));
        $catatanInternal = $this->input('catatan_internal');

        $this->merge([
            'status'           => $normalizedStatus,
            'tanggapan'        => is_string($tanggapan) ? trim(strip_tags($tanggapan)) : $tanggapan,
            'catatan_internal' => is_string($catatanInternal) ? trim(strip_tags($catatanInternal)) : $catatanInternal,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status'           => ['required', 'in:diajukan,diverifikasi,diproses,selesai,ditutup,ditolak'],
            'tanggapan'        => ['required', 'string', 'max:2000'],
            'catatan_internal' => ['nullable', 'string', 'max:2000'],
            'prioritas'        => ['nullable', 'in:rendah,sedang,tinggi'],
            'lampiran'         => ['nullable', 'array', 'max:5'],
            'lampiran.*'       => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required'    => 'Status penanganan baru wajib dipilih.',
            'status.in'          => 'Status penanganan yang dipilih tidak valid.',
            'tanggapan.required' => 'Tanggapan untuk mahasiswa wajib diisi.',
            'tanggapan.max'      => 'Tanggapan maksimal 2000 karakter.',
            'lampiran.max'       => 'Maksimal 5 berkas lampiran penanganan.',
            'lampiran.*.mimes'   => 'Format lampiran harus berupa JPG, JPEG, PNG, atau PDF.',
            'lampiran.*.max'     => 'Ukuran setiap berkas lampiran maksimal 5 MB.',
        ];
    }

    private function resolveRouteTicket(): ?ComplaintTicket
    {
        $kode = $this->route('kode');
        if ($kode !== null) {
            return ComplaintTicket::where('kode_tiket', (string) $kode)->first();
        }

        $id = $this->route('id');
        if ($id !== null) {
            return ComplaintTicket::find($id);
        }

        return null;
    }
}
