<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Review;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnrollmentController extends Controller
{
    public function index (Request $request)
    {
        $user =  $request->user();

        $query = Enrollment::with(['user:id,name', 'course'])->orderBy('id');

        if ($user->role === 'student') {
            $query->where('user_id', $user->id);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        $list = $query->get()->map(fn ($e) => [
            'id' => $e->id,
            'user' => $e->user,
            'course' => $e->course->only(['id', 'title', 'author'])
                        + ['total_lessons' => $e->course->totalLessons()],
            'enrolled_at' => $e->enrolled_at,
            'completed_at' => $e->completed_at,
            'dropped_at' => $e->dropped_at,
            'completed_lessons' => $e->completedLessons(),
            'progress_percentage' => $e->progress(),
            'refund' => $e->refund,
            'status' => $e->status,
            'is_reviewed' => Review::where('user_id', $e->user_id)
                                    ->where('course_id', $e->course_id)->exists(),
        ]);

        return ApiResponse::success(['enrollments' => $list], 'Get all enrollments successful');
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $request->validate(['course_id' => ['required', 'integer']]);

        $course = Course::find($request->course_id);
        if (! $course) {
            return ApiResponse::error('Not found', 404);
        }

        $statuses = Enrollment::where('user_id', $user->id)
           ->where('course_id', $course->id)
           ->pluck('status')->toArray();

        if (in_array('active', $statuses)) {
            return ApiResponse::error('You are already enrolled in this course', 400);
        }
        if (in_array('completed', $statuses)) {
            return ApiResponse::error('You have already completed this course', 400);
        }

        if ($course->prerequisite_course_id) {
            $prasyaratSelesai = Enrollment::where('user_id', $user->id)
                ->where('course_id', $course->prerequisite_course_id)
                ->where('status', 'completed')->exists();

            if (! $prasyaratSelesai) {
                return ApiResponse::error('You must complete the prerequisite course first', 400);
            }
        }

        if ($course->quota <= 0) {
            return ApiResponse::error('Course quota is full', 409);
        }

        $enrollment = DB::transaction(function () use ($user, $course) {
            $course->decrement('quota');

            return Enrollment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'enrolled_at' => now()->toDateString(),
                'status' => 'active',
            ]);
        });

        return ApiResponse::success([
            'id' => $enrollment->id,
            'course' => $course->only(['id', 'title', 'author', 'price'])
                        + ['total_lessons' => $course->totalLessons()],
            'enrolled_at' => $enrollment->enrolled_at,
            'completed_lessons' => 0,
            'progress_percentage' => 0 ,
            'status' => 'active',
        ], 'Enrollment successful', 201);
    }

    public function complete(Request $request, $id)
    {
        $user = $request->user();
        $enrollment = Enrollment::with('course')->findOrFail($id);

        if ($user->role === 'student' && $enrollment->user_id != $user->id) {
            return ApiResponse::error('Forbidden access', 403);
        }

        $done = $enrollment->completedLessons();
        $total = $enrollment->course->totalLessons();

        if ($done < $total) {
            return ApiResponse::error("You must complete all lessons first ($done/$total lessons)", 400);
        }
        if ($enrollment->status !== 'active') {
            return ApiResponse::error('Enrollment is not active', 400);
        }

        DB::transaction(function () use ($enrollment) {
            $enrollment->update(['status' => 'completed', 'completed_at' => now()->toDateString()]);
            $enrollment->course->increment('quota');
        });

        return ApiResponse::success([
            'id' => $enrollment->id,
            'course' => $enrollment->course->only(['id', 'title',]) + ['total_lessons' => $total],
            'enrolled_at' => $enrollment->enrolled_at,
            'completed_at' => $enrollment->completed_at,
            'completed_lessons' => $done,
            'status' => 'completed',
        ], 'Course completed successful');
    }

    public function drop(Request $request, $id)
    {
        $user = $request->user();
        $enrollment = Enrollment::with('course')->findOrFail($id);

        if ($user->role === 'student' && $enrollment->user_id != $user->id) {
            return ApiResponse::error('Forbidden access', 403);
        }
        if ($enrollment->status !== 'active') {
            return ApiResponse::error('Enrollment is not active', 400);
        }

        $course = $enrollment->course;
        $done = $enrollment->completedLessons();
        $total = $course->totalLessons();

        $days = abs((int) Carbon::parse($enrollment->enrolled_at)->startOfDay()->diffInDays(now()->startOfDay()));

        $refund = 0;
        if ($days <= 7 && $done * 5 < $total) {
            $refund = intdiv($course->price, 2);
        }

        DB::transaction(function () use ($enrollment, $course, $refund) {
            $enrollment->update([
                'status' => 'dropped',
                'dropped_at' => now()->toDateString(),
                'refund' => $refund,
            ]);
            $course->increment('quota');
        });

        return ApiResponse::success([
            'id' => $enrollment->id,
            'course' => $course->only(['id', 'title', 'price']) + ['total_lessons' => $total],
            'enrolled_at' => $enrollment->enrolled_at,
            'dropped_at' => $enrollment->dropped_at,
            'completed_lessons' => $done,
            'refund' => $refund,
            'status' => 'dropped',
        ], 'Course dropped successful');
    }
}
