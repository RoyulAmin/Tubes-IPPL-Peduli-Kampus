<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreTicketCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'pesan' => is_string($this->input('pesan')) ? trim(strip_tags($this->input('pesan'))) : $this->input('pesan'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pesan' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pesan.required' => 'Komentar wajib diisi.',
            'pesan.min'      => 'Komentar minimal 3 karakter.',
            'pesan.max'      => 'Komentar maksimal 1000 karakter.',
        ];
    }
}
