<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'category_id',
        'subject_id',
        'book_no',
        'isbn_no',
        'publisher_name',
        'author_name',
        'rack_number',
        'quantity',
        'available_quantity',
        'book_price',
        'description',
        'cover_photo',
    ];

    protected $casts = [
        'quantity'           => 'integer',
        'available_quantity' => 'integer',
        'book_price'         => 'float',
    ];

    protected $appends = [
        'cover_photo_url',
    ];

    public function getCoverPhotoUrlAttribute(): ?string
    {
        if (empty($this->cover_photo)) {
            return null;
        }
        if (str_starts_with($this->cover_photo, 'http://') || str_starts_with($this->cover_photo, 'https://')) {
            return $this->cover_photo;
        }
        return url($this->cover_photo);
    }

    public function category()
    {
        return $this->belongsTo(BookCategory::class, 'category_id');
    }

    public function subject()
    {
        return $this->belongsTo(LibrarySubject::class, 'subject_id');
    }

    public function issues()
    {
        return $this->hasMany(BookIssue::class, 'book_id');
    }

    public function activeIssues()
    {
        return $this->hasMany(BookIssue::class, 'book_id')->where('status', 'issued');
    }
}
