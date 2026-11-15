<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'name',
        'my_class_id',
        'description',
        'author',
        'book_type',
        'url',
        'location',
        'total_copies',
        'issued_copies',
        'school_id',
    ];

    //
}
