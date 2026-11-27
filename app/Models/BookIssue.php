<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class BookIssue extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'library_member_id',
        'book_id',
        'issue_date',
        'due_date',
        'return_date',
        'status',
        'note',
    ];

    protected $casts = [
        'issue_date'  => 'date:Y-m-d',
        'due_date'    => 'date:Y-m-d',
        'return_date' => 'date:Y-m-d',
    ];

    protected $appends = [
        'is_overdue',
    ];

    public function getIsOverdueAttribute(): bool
    {
        if ($this->status === 'returned' || empty($this->due_date)) {
            return false;
        }
        return Carbon::parse($this->due_date)->isPast();
    }

    public function member()
    {
        return $this->belongsTo(LibraryMember::class, 'library_member_id');
    }

    public function book()
    {
        return $this->belongsTo(Book::class, 'book_id');
    }
}
