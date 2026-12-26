<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'name',
        'my_class_id',
        'description',
        'author',
        'isbn',
        'accession_no',
        'book_type',
        'url',
        'location',
        'total_copies',
        'issued_copies',
        'school_id',
    ];

    public function my_class()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }
}
