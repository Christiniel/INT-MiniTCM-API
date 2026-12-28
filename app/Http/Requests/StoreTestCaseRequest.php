<?php

namespace App\Http\Requests;

use App\Models\TestCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTestCaseRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'steps' => ['required', 'array', 'min:1', 'max:30'],
            'steps.*' => ['required', 'string', 'max:1000'],
            'expected_result' => ['required', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(TestCase::STATUSES)],
        ];
    }
}
