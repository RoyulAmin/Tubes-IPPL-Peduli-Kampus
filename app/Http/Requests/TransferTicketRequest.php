<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class TransferTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'alasan' => is_string($this->input('alasan')) ? trim(strip_tags($this->input('alasan'))) : $this->input('alasan'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'alasan'     => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('service_id')) {
                    return;
                }

                $service = Service::find($this->integer('service_id'));
                if (!$service || !$service->is_active) {
                    $validator->errors()->add('service_id', 'Layanan tujuan tidak aktif atau tidak ditemukan.');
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
            'service_id.required' => 'Layanan tujuan wajib dipilih.',
            'service_id.exists'   => 'Layanan tujuan tidak terdaftar.',
            'alasan.required'     => 'Alasan pengalihan wajib diisi.',
            'alasan.min'          => 'Alasan pengalihan minimal 5 karakter.',
            'alasan.max'          => 'Alasan pengalihan maksimal 500 karakter.',
        ];
    }
}
