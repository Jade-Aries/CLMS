<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseArchive extends Model
{
    protected $table = 'courses_archive';

    protected $fillable = [
        'teacher_id',
        'title',
        'description',
        'category',
        'image',
        'status',
        'max_students',
        'finished_at',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'finished_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
