<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class TermResultRelease extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'exam_name',
        'term',
        'session',
        'is_released',
        'released_by',
        'released_at',
        're_moderation_notes',
    ];

    protected $casts = [
        'is_released' => 'boolean',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function releaser()
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
