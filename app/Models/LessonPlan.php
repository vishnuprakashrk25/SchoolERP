<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LessonPlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'teacher_id',
        'teacher_name',
        'subject_id',
        'subject_name',
        'title',
        'date',
        'class_id',
        'class_name',
        'section_id',
        'section_name',
        'chapter_number',
        'page_numbers',
        'no_of_periods',
        'objectives',
        'introductory_activities',
        'teaching_aids_activities',
        'status',
        'status_remarks',
        'reviewed_by',
        'reviewed_at'
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'reviewed_at' => 'datetime',
        'no_of_periods' => 'integer'
    ];

    protected $appends = [
        'class_section_name',
        'periods_label'
    ];

    public function teacher()
    {
        return $this->belongsTo(Staff::class, 'teacher_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function class()
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function schedules()
    {
        return $this->hasMany(LessonPlanSchedule::class, 'lesson_plan_id');
    }

    public function getClassSectionNameAttribute()
    {
        $className = $this->class ? $this->class->name : ($this->class_name ?: '');
        $sectionName = $this->section ? $this->section->name : ($this->section_name ?: '');

        if ($className && $sectionName) {
            return "{$className} - {$sectionName}";
        }
        return $className ?: $sectionName ?: '-';
    }

    public function getPeriodsLabelAttribute()
    {
        $periods = $this->no_of_periods ?? 1;
        return "{$periods} " . ($periods === 1 ? 'Period' : 'Periods');
    }
}
