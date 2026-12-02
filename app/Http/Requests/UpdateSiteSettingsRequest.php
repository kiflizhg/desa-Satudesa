<?php

namespace App\Http\Requests;

use App\SiteContent;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('cms.manage') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = [
            'settings' => ['required', 'array:'.implode(',', array_keys(SiteContent::fields())), 'min:1'],
            'settings.*' => ['nullable', 'string', 'max:50000'],
        ];
        foreach (SiteContent::fields() as $key => $field) {
            if ($field['type'] === 'url') {
                $rules['settings.'.$key] = ['nullable', 'url', 'max:500'];
            }
        }

        return $rules;
    }
}
