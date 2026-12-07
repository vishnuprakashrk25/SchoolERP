<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentTuteeEntry extends Model
{
    use SoftDeletes;

    protected $table = 'student_tutee_entries';

    protected $fillable = [
        'student_id',
        'class_id',
        'section_id',
        'academic_year_id',
        'tutor_id',
        'month',
        'year',
        'roll_no',
        'student_name',
        'class_name',
        'weeks',
        'academics',
        'grand_total',
    ];

    protected $casts = [
        'weeks'       => 'array',
        'academics'   => 'float',
        'grand_total' => 'float',
        'month'       => 'integer',
        'year'        => 'integer',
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
