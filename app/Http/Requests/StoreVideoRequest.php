<?php

namespace App\Http\Requests;

use App\Models\Chapter;
use App\Models\Video;
use App\Support\CourseAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $chapter = $this->route('chapter');

        if ($chapter instanceof Chapter) {
            return $user !== null && CourseAccess::canManage($user, $chapter->course);
        }

        $video = $this->route('video');

        return $user !== null
            && $video instanceof Video
            && CourseAccess::canManage($user, $video->chapter->course);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'file' => [$this->isMethod('POST') ? 'required' : 'nullable', 'file', 'mimes:mp4,mov,webm,mkv,avi', 'max:30720'],
            'sort_order' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان الفيديو مطلوب.',
            'file.required' => 'ملف الفيديو مطلوب.',
            'file.mimes' => 'الفيديو يجب أن يكون mp4 أو mov أو webm أو mkv أو avi.',
            'file.max' => 'حجم الفيديو يجب ألا يتجاوز 30 ميغابايت.',
            'sort_order.required' => 'ترتيب الفيديو مطلوب.',
            'sort_order.min' => 'ترتيب الفيديو يجب أن يكون 1 على الأقل.',
        ];
    }
}
