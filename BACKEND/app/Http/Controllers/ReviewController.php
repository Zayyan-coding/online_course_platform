<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Review;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, $id)
    {
        $user = $request->user();
        $course = Course::findOrFail($id);

        $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string'],
        ]);

        $selesai = Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'completed')->exists();

        if (! $selesai) {
            return ApiResponse::error('You must complete this course before reviewing', 400);
        }

        $sudahReview = Review::where('user_id', $user->id)->where('course_id', $course->id)->exists();

        if ($sudahReview) {
            return ApiResponse::error('You have already reviewed this course', 400);
        }

        $review = Review::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return ApiResponse::success([
            'id' => $review->id,
            'course' => $course->only(['id', 'title']),
            'user' => $user->only(['id', 'name']),
            'rating' => $review->rating,
            'comment' => $review->comment,
            'created_at' => $review->created_at->toDateString(),
        ], 'Review added successful', 201);
    }

    public function destroy($id, $reviewId)
    {
        $course = Course::findOrFail($id);

        Review::where('course_id', $course->id)->findOrFail($reviewId)->delete();

        return ApiResponse::success(null, 'Review deleted successful');
    }
}
