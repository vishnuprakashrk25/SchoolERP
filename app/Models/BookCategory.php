<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
    ];

    public function subjects()
    {
        return $this->hasMany(LibrarySubject::class, 'category_id');
    }

    public function books()
    {
        return $this->hasMany(Book::class, 'category_id');
    }
}
