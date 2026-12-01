<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'التقييم مطلوب.',
            'rating.integer' => 'التقييم يجب أن يكون رقماً.',
            'rating.min' => 'التقييم يجب أن يكون من 1 إلى 5.',
            'rating.max' => 'التقييم يجب أن يكون من 1 إلى 5.',
            'message.required' => 'رسالة التقييم مطلوبة.',
            'message.max' => 'رسالة التقييم يجب ألا تتجاوز 2000 حرف.',
        ];
    }
}
