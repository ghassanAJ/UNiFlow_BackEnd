<?php

namespace App\Http\Requests;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $course = $this->route('course');

        if ($user === null || ! $course instanceof Course) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $course->loadMissing('teacher');

        return $user->isTeacher() && $course->teacher?->user_id === $user->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->user()?->isAdmin()) {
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

        return [
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'title' => ['prohibited'],
            'teacher_id' => ['prohibited'],
            'specialization_id' => ['prohibited'],
            'status' => ['prohibited'],
            'type' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'اسم المادة مطلوب.',
            'title.prohibited' => 'لا يمكنك تعديل اسم المادة.',
            'image.image' => 'صورة المادة يجب أن تكون ملفاً صورياً.',
            'image.max' => 'حجم صورة المادة يجب ألا يتجاوز 2 ميغابايت.',
            'image_url.url' => 'رابط صورة المادة غير صالح.',
            'teacher_id.required' => 'المدرّس مطلوب.',
            'teacher_id.exists' => 'المدرّس غير موجود.',
            'teacher_id.prohibited' => 'لا يمكنك تغيير مدرّس المادة.',
            'specialization_id.required' => 'الاختصاص مطلوب.',
            'specialization_id.exists' => 'الاختصاص غير موجود.',
            'specialization_id.prohibited' => 'لا يمكنك تغيير اختصاص المادة.',
            'status.required' => 'حالة المادة مطلوبة.',
            'status.enum' => 'حالة المادة يجب أن تكون متوفرة أو غير متوفرة.',
            'status.prohibited' => 'لا يمكنك تغيير حالة المادة.',
            'type.required' => 'نوع المادة مطلوب.',
            'type.enum' => 'نوع المادة يجب أن يكون عملياً أو نظرياً.',
            'type.prohibited' => 'لا يمكنك تغيير نوع المادة.',
        ];
    }
}
