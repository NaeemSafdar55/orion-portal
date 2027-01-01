<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Permission checks arrive with the roles work in Phase 2.
    }

    public function rules(): array
    {
        $companyId = $this->route('company')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'dot_number' => ['nullable', 'string', 'max:50', Rule::unique('companies', 'dot_number')->ignore($companyId)->whereNull('deleted_at')],
            'mc_number' => ['nullable', 'string', 'max:50', Rule::unique('companies', 'mc_number')->ignore($companyId)->whereNull('deleted_at')],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:50'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'txdmv_number' => ['nullable', 'string', 'max:50'],
            'ein' => ['nullable', 'regex:/^\d{2}-\d{7}$/'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:40'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'consortium_name' => ['nullable', 'string', 'max:255'],
            'consortium_phone' => ['nullable', 'string', 'max:40'],
            'consortium_email' => ['nullable', 'email', 'max:255'],
            'insurance_company' => ['nullable', 'string', 'max:255'],
            'insurance_policy_number' => ['nullable', 'string', 'max:100'],
            'insurance_agent_name' => ['nullable', 'string', 'max:255'],
            'insurance_agent_phone' => ['nullable', 'string', 'max:40'],
            'insurance_coverage' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Company name is required.',
            'dot_number.unique' => 'Another company already has that DOT number.',
            'mc_number.unique' => 'Another company already has that MC number.',
            'ein.regex' => 'An EIN is nine digits, for example 12-3456789.',
            'owner_email.email' => 'Enter a valid email address for the owner.',
            'contact_email.email' => 'Enter a valid email address for the contact.',
            'consortium_email.email' => 'Enter a valid email address for the consortium.',
        ];
    }

    /**
     * People type an EIN with and without the dash. Nine digits are stored one
     * way, and anything else is left alone for the rule above to refuse.
     */
    protected function prepareForValidation(): void
    {
        $ein = $this->input('ein');

        if (is_string($ein) && preg_match('/^\s*(\d{2})[\s-]?(\d{7})\s*$/', $ein, $parts)) {
            $this->merge(['ein' => $parts[1].'-'.$parts[2]]);
        }
    }
}
