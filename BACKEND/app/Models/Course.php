<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = [];

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function lessons()
    {
        return $this->hasManyThrough(Lesson::class, Section::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function prerequisite()
    {
        return $this->belongsTo(Course::class, 'prerequisite_course_id');
    }

    public function totalLessons()
    {
        return $this->lessons()->count();
    }

    public function totalReviews()
    {
        return $this->reviews()->count();
    }

    public function averageRating()
    {
        $average = $this->reviews()->avg('rating');

        if ($average === null) {
            return null;
        }

        return round($average, 1);
    }
}
