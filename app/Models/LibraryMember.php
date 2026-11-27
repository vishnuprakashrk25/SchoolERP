<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LibraryMember extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'member_type',
        'member_id',
        'user_id',
        'student_id',
        'staff_id',
        'name',
        'email',
        'phone',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function issues()
    {
        return $this->hasMany(BookIssue::class, 'library_member_id');
    }

    public function activeIssues()
    {
        return $this->hasMany(BookIssue::class, 'library_member_id')->where('status', 'issued');
    }
}
