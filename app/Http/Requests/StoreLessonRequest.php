<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'teacher';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $courseId = $this->route('course')?->id ?? $this->input('course_id');

        return [
            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'id')->where(function ($query) {
                    return $query->where('teacher_id', $this->user()?->id);
                }),
            ],
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('lessons', 'title')->where(function ($query) use ($courseId) {
                    return $query->where('course_id', $courseId);
                }),
            ],
            'description' => ['required', 'string'],
            'video' => [
                'nullable',
                'file',
                'mimetypes:video/mp4,video/quicktime,video/x-msvideo',
                'max:102400',
                'required_without:module',
            ],
            'module' => [
                'nullable',
                'file',
                'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'max:25600',
                'required_without:video',
            ],
            'publish_immediately' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'video.required_without' => 'Please upload a lesson video or attach a module file.',
            'module.required_without' => 'Please upload a lesson video or attach a module file.',
            'course_id.exists' => 'You can only add lessons to your own courses.',
            'title.unique' => 'A lesson with this name already exists in this course. Please choose a different name.',
        ];
    }
}
