<?php

namespace App\Http\Requests;

use App\Enums\ChapterFileType;
use App\Models\Chapter;
use App\Models\PdfFile;
use App\Support\CourseAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePdfFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $chapter = $this->route('chapter');

        if ($chapter instanceof Chapter) {
            return $user !== null && CourseAccess::canManage($user, $chapter->course);
        }

        $file = $this->route('pdfFile') ?? $this->route('chapterFile');

        return $user !== null
            && $file instanceof PdfFile
            && CourseAccess::canManage($user, $file->chapter->course);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ChapterFileType::class)],
            'file' => [$this->isMethod('POST') ? 'required' : 'nullable', 'file', 'mimes:pdf,ppt,pptx', 'max:20480'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان الملف مطلوب.',
            'type.required' => 'نوع الملف مطلوب.',
            'type.enum' => 'نوع الملف يجب أن يكون PDF أو بوربوينت.',
            'file.required' => 'الملف مطلوب.',
            'file.mimes' => 'الملف يجب أن يكون PDF أو بوربوينت.',
            'file.max' => 'حجم الملف يجب ألا يتجاوز 20 ميغابايت.',
        ];
    }
}
