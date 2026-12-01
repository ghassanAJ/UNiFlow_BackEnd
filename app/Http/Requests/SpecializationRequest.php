<?php

namespace App\Http\Requests;

use App\Models\Specialization;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SpecializationRequest extends FormRequest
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
        $specialization = $this->route('specialization');
        $specializationId = $specialization instanceof Specialization ? $specialization->id : null;
        $collegeId = $this->input('college_id', $specialization instanceof Specialization ? $specialization->college_id : null);

        return [
            'college_id' => ['required', 'integer', 'exists:colleges,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('specializations', 'name')
                    ->where('college_id', $collegeId)
                    ->ignore($specializationId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'college_id.required' => 'الكلية مطلوبة.',
            'college_id.exists' => 'الكلية غير موجودة.',
            'name.required' => 'اسم الاختصاص مطلوب.',
            'name.unique' => 'هذا الاختصاص موجود مسبقاً في الكلية.',
        ];
    }
}
