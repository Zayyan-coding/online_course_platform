<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Section;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function index(Request $request, $id)
    {
        $enrollment = Enrollment::with('course')->findOrFail($id);

        if ($enrollment->user_id != $request->user()->id) {
            return ApiResponse::error('Forbidden access', 403);
        }
        if ($enrollment->status !== 'active') {
            return ApiResponse::error('Enrollment is not active', 400);
        }

        $done = LessonCompletion::where('enrollment_id', $enrollment->id)->pluck('lesson_id')->toArray();

        $sections = Section::where('course_id', $enrollment->course_id)
           ->orderBy('order')
           ->with(['lessons' => fn ($q) => $q->orderBy('order')])
           ->get()
           ->map(fn ($s) => [
            'id' => $s->id,
            'title' => $s->title,
            'order' => $s->order,
            'lessons' => $s->lessons->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'order' => $l->order,
                'is_completed' => in_array($l->id, $done),
            ]),
           ]);

        return ApiResponse::success([
            'enrollment_id' => $enrollment->id,
            'course' => $enrollment->course->only(['id', 'title', 'author']),
            'completed_lessons' => count($done),
            'total_lessons' => $enrollment->course->totalLessons(),
            'progress_percentage' => $enrollment->progress(),
            'sections' => $sections,
        ], 'Get lessons successful');
    }

    public function show(Request $request, $id, $lessonId)
    {
        $enrollment = Enrollment::findOrFail($id);
        $lesson = Lesson::with('section')->findOrFail($lessonId);

        if ($lesson->section->course_id != $enrollment->course_id) {
            return ApiResponse::error('Not found', 404);
        }
        if ($enrollment->user_id != $request->user() ->id) {
            return ApiResponse::error('Forbidden access', 403);
        }
        if ($enrollment->status !== 'active') {
            return ApiResponse::error('Enrollment is not active', 400);
        }

        $urutan = Lesson::join('sections', 'lessons.section_id', '=', 'sections.id')
           ->where('sections.course_id', $enrollment->course_id)
           ->orderBy('sections.order')
           ->orderBy('lessons.order')
           ->pluck('lessons.id')->toArray();

        $posisi = array_search($lesson->id, $urutan);

        return ApiResponse::success([
            'id' => $lesson->id,
            'title' => $lesson->title,
            'content' => $lesson->content,
            'order' => $lesson->order,
            'section' => $lesson->section->only(['id', 'title',]),
            'is_completed' => LessonCompletion::where('enrollment_id', $enrollment->id)
                                 ->where('lesson_id', $lesson->id)->exists(),
            'next_lesson_id' => $urutan[$posisi + 1] ?? null,
            'prev_lesson_id' => $urutan[$posisi - 1] ?? null,
        ], 'Get lesson successful');
    }

    public function complete(Request $request, $id, $lessonId)
    {
        $enrollment = Enrollment::with('course')->findOrFail($id);
        $lesson = Lesson::with('section')->findOrFail($lessonId);

        if ($lesson->section->course_id != $enrollment->course_id) {
            return ApiResponse::error('Not found', 404);
        }
        if ($enrollment->user_id != $request->user()->id) {
            return ApiResponse::error('Forbidden access', 403);
        }

        $sudah = LessonCompletion::where('enrollment_id', $enrollment->id)
           ->where('lesson_id', $lesson->id)->exists();

        if ($sudah) {
            return ApiResponse::error('Lesson already completed', 400);
        }
        if ($enrollment->status !== 'active') {
            return ApiResponse::error('Enrollment is not active', 400);
        }

        LessonCompletion::create([
            'enrollment_id' => $enrollment->id,
            'lesson_id' => $lesson->id,
            'completed_at' => now(),
        ]);

        return ApiResponse::success([
            'lesson_id' => $lesson->id,
            'lesson_title' => $lesson->title,
            'completed_at' => now()->toDateString(),
            'completed_lessons' => $enrollment->completedLessons(),
            'total_lessons' => $enrollment->course->totalLessons(),
            'progress_percentage' => $enrollment->progress(),
        ], 'Lesson completed successful');
    }
}
