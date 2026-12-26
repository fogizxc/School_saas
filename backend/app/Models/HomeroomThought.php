<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class HomeroomThought extends Model
{
    use BelongsToSchool;
    protected $fillable = [
        'school_id',
        'teacher_id',
        'class_name',
        'title',
        'quote',
        'reflection',
        'category',
        'category_color',
        'category_icon',
        'author',
        'date_for',
        'is_active',
    ];

    protected $casts = [
        'date_for' => 'datetime',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
