<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TuteeNotedStudent extends Model
{
    use SoftDeletes;

    protected $table = 'tutee_noted_students';

    protected $fillable = [
        'class_id',
        'section_id',
        'student_id',
        'tutor_id',
        'tutor_name',
        'date',
        'student_name',
        'remarks',
        'solution_further_step',
        'result',
        'sign',
        'final_status',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function class()
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function tutor()
    {
        return $this->belongsTo(Staff::class, 'tutor_id');
    }
}
