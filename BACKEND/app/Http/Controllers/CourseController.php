<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\Section;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $query = Course::query();

        if ($request->search) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%$s%")->orWhere('author', 'like', "%$s%");
            });
        }
        if ($request->category) {
            $query->where('category', $request->category);
        }
        if ($request->boolean('available')) {
            $query->where('quota', '>', 0);
        }

        $courses = $query->orderBy('id')->get()->map(function ($c) {
            return array_merge($this->basic($c), [
                'total_lessons' => $c->totalLessons(),
                'average_rating' => $c->averageRating(),
                'total_reviews' => $c->totalReviews(),
            ]);
        });

        return ApiResponse::success(['courses' => $courses], 'Get all courses successful');
    }

    public function show ($id)
    {
        $course = Course::with('prerequisite:id,title')->findOrFail($id);

        $sections = Section::where('course_id', $id)->orderBy('order')
           ->with(['lessons' => fn ($q) => $q->select('id', 'section_id', 'title', 'order')->orderBy('order')])
           ->get(['id', 'title', 'order']);

        $reviews = Review::with('user:id,name')->where('course_id', $id)->orderBy('id')->get()
           ->map(fn ($r) => [
            'id' => $r->id,
            'user' => $r->user,
            'rating' => $r->rating,
            'comment' => $r->comment,
            'created_at' => $r->created_at->toDateString(),
           ]);

        return ApiResponse::success(array_merge(
            $course->only(['id', 'title', 'description', 'author', 'category', 'price', 'quota']),
            [
                'total_lessons' => $course->totalLessons(),
                'prerequisite_course' => $course->prerequisite,
                'average_rating' => $course->averageRating(),
                'total_reviews' => $course->totalReviews(),
                'sections' => $sections,
                'reviews' => $reviews,
            ]
        ), 'Get course successful');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string'],
            'description' => ['required', 'string'],
            'author' => ['required', 'string'],
            'category' => ['required', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'quota' => ['required', 'integer', 'min:1'],
            'prerequisite_course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $course =  Course::create($data)->refresh();

        return ApiResponse::success($this->basic($course), 'Course created successful', 201);
    }

       public function update(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        $data = $request->validate([
            'title' => ['sometimes', 'string'],
            'description' => ['sometimes', 'string'],
            'author' => ['sometimes', 'string'],
            'category' => ['sometimes', 'string'],
            'price' => ['sometimes', 'integer', 'min:0'],
            'quota' => ['sometimes', 'integer', 'min:1'],
            'prerequisite_course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $course->update($data);

        return ApiResponse::success($this->basic($course->refresh()), 'Course updated successful');
    }

    public function destroy($id)
    {
        $course = Course::findOrFail($id);

        if (Enrollment::where('course_id', $id)->where('status', 'active')->exists()) {
            return ApiResponse::error('Course still has active enrollments', 409);
        }

        $course->delete();

        return ApiResponse::success(null, 'Course deleted successful');
    }

    public function addSection(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        $data = $request->validate([
            'title' => ['required', 'string'],
            'order' => ['required', 'integer', 'min:1'],
        ]);

        $section = Section::create($data + ['course_id' => $course->id])->refresh();

        return ApiResponse::success(
            $section->only(['id', 'course_id', 'title_id', 'order']),
            'Section added successful',
            201
        );
    }

    public function addLesson(Request $request, $id)
    {
        $section = Section::findOrFail($id);

        $data = $request->validate([
            'title' => ['required', 'string'],
            'content' => ['required', 'string'],
            'order' => ['required', 'integer', 'min:1'],
        ]);

        $lesson = Lesson::create($data + ['section_id' => $section->id])->refresh();

        return ApiResponse::success(
            $lesson->only(['id', 'section_id', 'title', 'order']),
            'Lesson added successful',
            201
        );
    }

    private function basic ($course)
    {
        return $course->only([
            'id', 'title', 'description', 'author', 'category',
            'price', 'quota', 'prerequisite_course_id',
        ]);
    }
}
