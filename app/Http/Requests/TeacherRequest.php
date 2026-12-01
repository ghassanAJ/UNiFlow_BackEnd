<?php

namespace App\Http\Requests;

use App\Models\Teacher;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherRequest extends FormRequest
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
        $teacher = $this->route('teacher');
        $teacherId = $teacher instanceof Teacher ? $teacher->id : null;
        $userId = $teacher instanceof Teacher ? $teacher->user_id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'university_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'university_id')->ignore($userId),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
                Rule::unique('teachers', 'email')->ignore($teacherId),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'photo_url' => ['nullable', 'url', 'max:2048'],
            'password' => [
                $this->isMethod('POST') ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'اسم المدرّس مطلوب.',
            'university_id.required' => 'الرقم الجامعي مطلوب.',
            'university_id.unique' => 'الرقم الجامعي مستخدم مسبقاً.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'البريد الإلكتروني غير صالح.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
            'phone.max' => 'رقم الهاتف طويل جداً.',
            'photo.image' => 'صورة المدرّس يجب أن تكون ملفاً صورياً.',
            'photo.max' => 'حجم صورة المدرّس يجب ألا يتجاوز 2 ميغابايت.',
            'photo_url.url' => 'رابط صورة المدرّس غير صالح.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ];
    }
}
