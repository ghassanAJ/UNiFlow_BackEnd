<?php

namespace App\Http\Requests;

use App\Models\College;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollegeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $college = $this->route('college');
        $collegeId = $college instanceof College ? $college->id : null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('colleges', 'name')->ignore($collegeId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'اسم الكلية مطلوب.',
            'name.unique' => 'اسم الكلية مستخدم مسبقاً.',
        ];
    }
}
