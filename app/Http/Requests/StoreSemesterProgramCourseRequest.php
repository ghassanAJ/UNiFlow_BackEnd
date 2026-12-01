<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSemesterProgramCourseRequest extends FormRequest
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
        $student = $this->route('student');
        $studentId = $student instanceof User ? $student->id : null;

        return [
            'semester' => ['required', 'integer', 'min:1', 'max:12'],
            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
                Rule::unique('semester_program_courses', 'course_id')->where('student_id', $studentId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'semester.required' => 'رقم الفصل مطلوب.',
            'semester.integer' => 'رقم الفصل يجب أن يكون رقماً.',
            'semester.min' => 'رقم الفصل يجب أن يكون 1 على الأقل.',
            'semester.max' => 'رقم الفصل يجب ألا يتجاوز 12.',
            'course_id.required' => 'المادة مطلوبة.',
            'course_id.exists' => 'المادة غير موجودة.',
            'course_id.unique' => 'هذه المادة موجودة مسبقاً في برنامج الطالب.',
        ];
    }
}
