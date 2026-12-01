<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'start_date',
        'end_date',
        'color',
        'role',
        'roles',
        'location',
        'url',
        'google_event_id'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date'   => 'datetime',
        'roles'      => 'array',
    ];

    /**
     * Ensure roles always returns an array even for legacy single-role records.
     */
    public function getRolesAttribute($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        if (is_array($value)) {
            return $value;
        }
        if (!empty($this->attributes['role'])) {
            return array_values(array_filter(array_map('trim', explode(',', $this->attributes['role']))));
        }
        return [];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
