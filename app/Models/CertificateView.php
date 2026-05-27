<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateView extends Model
{
    protected $fillable = [
        'student_id',
        'course_id',
        'viewed',
        'downloaded',
        'viewed_at',
        'downloaded_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed' => 'boolean',
            'downloaded' => 'boolean',
            'viewed_at' => 'datetime',
            'downloaded_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
