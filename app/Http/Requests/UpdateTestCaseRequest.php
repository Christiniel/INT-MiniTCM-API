<?php

namespace App\Http\Requests;

use App\Models\TestCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTestCaseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'steps' => ['sometimes', 'required', 'array', 'min:1', 'max:30'],
            'steps.*' => ['required', 'string', 'max:1000'],
            'expected_result' => ['sometimes', 'required', 'string', 'max:5000'],
            'status' => ['sometimes', 'required', Rule::in(TestCase::STATUSES)],
        ];
    }
}
