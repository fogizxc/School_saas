<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Illuminate\Database\Eloquent\Model;

class BookRequest extends Model
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'book_id',
        'user_id',
        'start_date',
        'end_date',
        'returned',
        'status',
        'school_id',
    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\User::class);
    }
}
