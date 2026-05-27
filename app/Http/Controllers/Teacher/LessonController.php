<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLessonRequest;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function store(StoreLessonRequest $request, Course $course): RedirectResponse
    {
        if ($course->teacher_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validated();

        $lesson = new Lesson([
            'title' => $data['title'],
            'description' => $data['description'],
            'teacher_id' => $request->user()->id,
            'is_published' => (bool) ($data['publish_immediately'] ?? false),
            'published_at' => ($data['publish_immediately'] ?? false) ? now() : null,
        ]);

        if ($request->hasFile('video')) {
            $lesson->video_path = $request->file('video')->store('lessons/videos', 'public');
        }

        if ($request->hasFile('module')) {
            $lesson->module_path = $request->file('module')->store('lessons/modules', 'public');
        }

        $course->lessons()->save($lesson);

        return redirect()
            ->route('teacher.courses.index')
            ->with('success', 'Lesson created successfully.');
    }
}
