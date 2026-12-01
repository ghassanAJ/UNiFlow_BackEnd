<?php

namespace App\Http\Requests;

use App\Models\Chapter;
use App\Models\Quiz;
use App\Support\CourseAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class QuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $chapter = $this->route('chapter');

        if ($chapter instanceof Chapter) {
            return $user !== null && CourseAccess::canManage($user, $chapter->course);
        }

        $quiz = $this->route('quiz');

        return $user !== null
            && $quiz instanceof Quiz
            && CourseAccess::canManage($user, $quiz->chapter->course);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'full_mark' => ['required', 'integer', 'min:1', 'max:1000'],
            'questions_count' => ['required', 'integer', 'min:1', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان الكويز مطلوب.',
            'duration_minutes.required' => 'مدة الكويز مطلوبة.',
            'duration_minutes.min' => 'مدة الكويز يجب أن تكون دقيقة واحدة على الأقل.',
            'full_mark.required' => 'العلامة الكاملة مطلوبة.',
            'full_mark.min' => 'العلامة الكاملة يجب أن تكون 1 على الأقل.',
            'questions_count.required' => 'عدد الأسئلة مطلوب.',
            'questions_count.min' => 'عدد الأسئلة يجب أن يكون 1 على الأقل.',
        ];
    }
}
