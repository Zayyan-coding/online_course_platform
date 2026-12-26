<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function completions()
    {
        return $this->hasMany(LessonCompletion::class);
    }

    public function completedLessons()
    {
        return $this->completions()->count();
    }

    public function progress()
    {
        $total = $this->course->totalLessons();

        if ($total == 0) {
            return 0;
        }

        return round($this->completedLessons() / $total * 100, 1);
    }
}
