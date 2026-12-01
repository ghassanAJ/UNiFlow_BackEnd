<?php

namespace App\Http\Requests;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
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
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'specialization_id' => ['required', 'integer', 'exists:specializations,id'],
            'status' => ['required', Rule::enum(CourseStatus::class)],
            'type' => ['required', Rule::enum(CourseType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'اسم المادة مطلوب.',
            'image.image' => 'صورة المادة يجب أن تكون ملفاً صورياً.',
            'image.max' => 'حجم صورة المادة يجب ألا يتجاوز 2 ميغابايت.',
            'image_url.url' => 'رابط صورة المادة غير صالح.',
            'teacher_id.required' => 'المدرّس مطلوب.',
            'teacher_id.exists' => 'المدرّس غير موجود.',
            'specialization_id.required' => 'الاختصاص مطلوب.',
            'specialization_id.exists' => 'الاختصاص غير موجود.',
            'status.required' => 'حالة المادة مطلوبة.',
            'status.enum' => 'حالة المادة يجب أن تكون متوفرة أو غير متوفرة.',
            'type.required' => 'نوع المادة مطلوب.',
            'type.enum' => 'نوع المادة يجب أن يكون عملياً أو نظرياً.',
        ];
    }
}
