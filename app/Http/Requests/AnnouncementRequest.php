<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnnouncementRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:5000'],
            'image' => [$this->isMethod('POST') ? 'required' : 'nullable', 'image', 'max:2048'],
            'published_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان الإعلان مطلوب.',
            'description.required' => 'وصف الإعلان مطلوب.',
            'image.required' => 'صورة الإعلان مطلوبة.',
            'image.image' => 'صورة الإعلان يجب أن تكون ملفاً صورياً.',
            'image.max' => 'حجم صورة الإعلان يجب ألا يتجاوز 2 ميغابايت.',
            'published_at.required' => 'وقت النشر مطلوب.',
            'published_at.date' => 'وقت النشر غير صالح.',
        ];
    }
}
