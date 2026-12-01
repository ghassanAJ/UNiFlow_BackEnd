<?php

namespace App\Http\Requests;

use App\Models\Chapter;
use App\Models\Course;
use App\Support\CourseAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $course = $this->route('course');

        if ($course instanceof Course) {
            return $user !== null && CourseAccess::canManage($user, $course);
        }

        $chapter = $this->route('chapter');

        return $user !== null
            && $chapter instanceof Chapter
            && CourseAccess::canManage($user, $chapter->course);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $chapter = $this->route('chapter');
        $course = $this->route('course');
        $courseId = $course instanceof Course
            ? $course->id
            : ($chapter instanceof Chapter ? $chapter->course_id : null);
        $chapterId = $chapter instanceof Chapter ? $chapter->id : null;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'sort_order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('chapters', 'sort_order')->where('course_id', $courseId)->ignore($chapterId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان المحاضرة مطلوب.',
            'description.required' => 'وصف المحاضرة مطلوب.',
            'sort_order.required' => 'رقم المحاضرة مطلوب.',
            'sort_order.min' => 'رقم المحاضرة يجب أن يكون 1 على الأقل.',
            'sort_order.unique' => 'رقم هذه المحاضرة مستخدم في المادة.',
        ];
    }
}
