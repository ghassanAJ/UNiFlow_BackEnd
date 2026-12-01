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
            'url' => ['required', 'url', 'max:2048'],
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
            'url.required' => 'رابط الفيديو مطلوب.',
            'url.url' => 'رابط الفيديو غير صالح.',
            'sort_order.required' => 'ترتيب الفيديو مطلوب.',
            'sort_order.min' => 'ترتيب الفيديو يجب أن يكون 1 على الأقل.',
        ];
    }
}
