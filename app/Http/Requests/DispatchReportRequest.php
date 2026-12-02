<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DispatchReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('reports.dispatch') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'assigned_to' => ['required', Rule::exists('users', 'id')->where('account_status', 'active')],
            'dispatch_note' => ['required', 'string', 'max:3000'],
        ];
    }
}
