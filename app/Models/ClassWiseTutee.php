<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClassWiseTutee extends Model
{
    use SoftDeletes;

    protected $table = 'class_wise_tutees';

    protected $fillable = [
        'class_id',
        'section_id',
        'academic_year_id',
        'class_name',
        'criterias',
        'academics_mark',
    ];

    protected $casts = [
        'criterias'      => 'array',
        'academics_mark' => 'float',
    ];

    public function class()
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }
}
