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
            'image_url' => ['required', 'url', 'max:2048'],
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
            'image_url.required' => 'رابط صورة الإعلان مطلوب.',
            'image_url.url' => 'رابط صورة الإعلان غير صالح.',
            'published_at.required' => 'وقت النشر مطلوب.',
            'published_at.date' => 'وقت النشر غير صالح.',
        ];
    }
}
