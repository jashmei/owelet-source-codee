<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Import a handoff ZIP and register the new Claude API account. */
class ImportHandoffRequest extends FormRequest
{
    /** Never flash these back into the session after a validation error. */
    protected $dontFlash = ['api_key', 'handoff_zip', 'password', 'password_confirmation'];

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('manage', \App\Models\ClaudeAccount::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'account_name' => trim((string) $this->input('account_name', '')),
            'api_key'      => trim((string) $this->input('api_key', '')),
            'quota_limit'  => $this->input('quota_limit') === '' ? null : $this->input('quota_limit'),
        ]);
    }

    public function rules(): array
    {
        return [
            'handoff_zip'  => ['required', 'file', 'mimes:zip', 'max:' . (int) config('claude.import_max_kb', 10240)],
            'account_name' => ['required', 'string', 'max:100', Rule::unique('claude_accounts', 'account_name')],
            'api_key'      => ['required', 'string', 'min:8', 'max:500', 'regex:/^\S+$/'],
            'quota_limit'  => ['nullable', 'integer', 'min:0', 'max:9000000000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'handoff_zip.required'  => 'Choose the handoff ZIP file.',
            'handoff_zip.mimes'     => 'The file must be a .zip handoff file.',
            'handoff_zip.max'       => 'The handoff ZIP is too big.',
            'handoff_zip.uploaded'  => 'The ZIP could not be uploaded. It may be bigger than the server allows.',
            'account_name.required' => 'Give this Claude account a name.',
            'account_name.unique'   => 'An account with that name already exists.',
            'api_key.required'      => 'Enter the API key for the new account.',
            'api_key.min'           => 'That does not look like an API key.',
            'api_key.regex'         => 'The API key cannot contain spaces.',
            'quota_limit.integer'   => 'The token quota must be a whole number.',
        ];
    }
}
