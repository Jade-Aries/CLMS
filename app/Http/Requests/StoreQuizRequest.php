<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuizRequest extends FormRequest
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
        return [
            'lesson_id' => [
                'required',
                'integer',
                Rule::exists('lessons', 'id')->where(function ($query) {
                    return $query->where('teacher_id', $this->user()?->id);
                }),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.text' => ['required', 'string'],
            'questions.*.type' => ['required', 'string', 'in:multiple_choice'],
            'questions.*.required' => ['boolean'],
            'questions.*.options' => ['required', 'array', 'min:2'],
            'questions.*.options.*.text' => ['required', 'string'],
            'questions.*.options.*.is_correct' => ['boolean'],
            'time_limit' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'lesson_id.exists' => 'You can only add quizzes to your own lessons.',
            'questions.required' => 'Please add at least one question to the quiz.',
            'questions.min' => 'Please add at least one question to the quiz.',
            'questions.*.options.min' => 'Each question must have at least 2 options.',
        ];
    }
}
