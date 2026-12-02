<?php

namespace App\Http\Requests;

use App\Models\ReportCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasPermission('reports.create')
            && (! $user->hasRole('warga') || $user->isVerifiedResident());
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'category_id' => ['required', Rule::exists('report_categories', 'id')->where('is_active', true)],
            'service_id' => ['nullable', 'integer', Rule::exists('public_services', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $category = ReportCategory::query()->find($this->integer('category_id'));
            $serviceId = $this->input('service_id');

            if ($category?->slug === 'pelayanan' && ($serviceId === null || $serviceId === '')) {
                $validator->errors()->add('service_id', 'Pilih jenis pelayanan yang Anda perlukan.');
            }

            if ($category?->slug !== 'pelayanan' && $serviceId !== null && $serviceId !== '') {
                $validator->errors()->add('service_id', 'Jenis pelayanan hanya dapat dipilih untuk permohonan pelayanan.');
            }

            if ($category?->slug === 'pelayanan' && ! $this->user()?->hasRole('warga')) {
                $validator->errors()->add('category_id', 'Permohonan pelayanan langsung hanya tersedia untuk warga.');
            }
        }];
    }
}
