<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof Invoice && ($this->user()?->can('update', $invoice) ?? false);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('purpose')) {
            return;
        }

        $purpose = $this->input('purpose');

        if (is_string($purpose)) {
            $trimmed = trim($purpose);
            $this->merge([
                'purpose' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'project_id' => [
                'bail',
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (! is_numeric($value) || ! Project::query()->forUser($user)->whereKey((int) $value)->exists()) {
                        $fail('Choose a project.');
                    }
                },
            ],
            'purpose' => ['nullable', 'string', 'max:255'],
            'amount' => [
                'bail',
                'required',
                'numeric',
                'min:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(?:\.\d{1,3})?$/',
            ],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'string', Rule::in(['draft', 'pending', 'paid', 'overdue'])],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'project_id.required' => 'Choose a project.',
            'project_id.integer' => 'Choose a project.',
            'amount.numeric' => 'Enter the amount as a number without commas, like 1250.500.',
            'amount.min' => 'Enter the amount as a number without commas, like 1250.500.',
            'amount.max' => 'Enter the amount as a number without commas, like 1250.500.',
            'amount.regex' => 'Enter the amount as a number without commas, like 1250.500.',
            'due_date.date_format' => 'Enter a valid due date.',
        ];
    }
}
