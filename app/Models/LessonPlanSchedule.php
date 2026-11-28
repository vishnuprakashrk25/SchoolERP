<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonPlanSchedule extends Model
{
    protected $fillable = [
        'lesson_plan_id',
        'assignment_type',
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday'
    ];

    public function lessonPlan()
    {
        return $this->belongsTo(LessonPlan::class, 'lesson_plan_id');
    }
}
