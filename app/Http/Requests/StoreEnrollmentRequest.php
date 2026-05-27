<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'student';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'id')->where('status', 'approved'),
                Rule::unique('enrollments', 'course_id')->where(function ($query) {
                    return $query->where('student_id', $this->user()?->id);
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.exists' => 'The selected course is not available for enrollment.',
            'course_id.unique' => 'You have already requested enrollment in this course.',
        ];
    }
}
