<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'fee_group_id',
        'name',
        'code',
        'description',
        'billing_cycle',
        'school_id',
        'academic_year_id',
        'created_by',
        'updated_by',
    ];

    public function feeGroup()
    {
        return $this->belongsTo(FeeGroup::class, 'fee_group_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function classAmounts()
    {
        return $this->hasMany(FeeTypeClassAmount::class, 'fee_type_id');
    }

    public function structureItems()
    {
        return $this->hasMany(FeeStructureItem::class, 'fee_type_id');
    }
}
