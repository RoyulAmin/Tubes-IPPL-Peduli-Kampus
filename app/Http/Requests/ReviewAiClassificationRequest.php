<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class ReviewAiClassificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'review_status'         => ['required', 'in:sesuai,dikoreksi'],
            'predicted_category_id' => ['required_if:review_status,dikoreksi', 'nullable', 'integer', 'exists:categories,id'],
            'predicted_service_id'  => ['nullable', 'integer', 'exists:services,id'],
            'predicted_priority'    => ['required_if:review_status,dikoreksi', 'nullable', 'in:rendah,sedang,tinggi'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('review_status') !== 'dikoreksi') {
                    return;
                }

                $categoryId = $this->input('predicted_category_id');
                if ($categoryId !== null && $categoryId !== '' && !$validator->errors()->has('predicted_category_id')) {
                    $category = Category::find((int) $categoryId);
                    if (!$category || !$category->is_active) {
                        $validator->errors()->add('predicted_category_id', 'Kategori koreksi tidak aktif atau tidak ditemukan.');
                        return;
                    }
                }

                $serviceId = $this->input('predicted_service_id');
                if ($serviceId !== null && $serviceId !== '' && !$validator->errors()->has('predicted_service_id')) {
                    $service = Service::find((int) $serviceId);
                    if (!$service || !$service->is_active) {
                        $validator->errors()->add('predicted_service_id', 'Layanan koreksi tidak aktif atau tidak ditemukan.');
                        return;
                    }

                    if ($categoryId !== null && $categoryId !== '' && (int) $service->category_id !== (int) $categoryId) {
                        $validator->errors()->add('predicted_service_id', 'Layanan koreksi tidak sesuai dengan kategori yang dipilih.');
                    }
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
            'review_status.required'            => 'Status tinjauan AI wajib dipilih.',
            'review_status.in'                  => 'Status tinjauan AI harus bernilai sesuai atau dikoreksi.',
            'predicted_category_id.required_if' => 'Kategori koreksi wajib dipilih saat status dikoreksi.',
            'predicted_category_id.exists'      => 'Kategori koreksi tidak terdaftar.',
            'predicted_service_id.exists'       => 'Layanan koreksi tidak terdaftar.',
            'predicted_priority.required_if'    => 'Prioritas koreksi wajib dipilih saat status dikoreksi.',
            'predicted_priority.in'             => 'Prioritas koreksi tidak valid.',
        ];
    }
}
