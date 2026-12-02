<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;

class StoreReportResponseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report instanceof Report
            && $this->user()?->can('respond', $report) === true
            && ($this->input('visibility') !== 'internal'
                || ($this->user()?->hasRole('sekdes') === true && $this->user()?->hasPermission('reports.respond') === true)
                || ($this->user()?->hasRole('perangkat') === true
                    && $report->currentAssignment()->where('assigned_to', $this->user()->id)->exists()));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:10000'],
            'visibility' => ['required', 'in:public,internal'],
        ];
    }
}
