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
        'fine_amount',
        'fine_paid',
        'returned_at',
        'school_id',
    ];

    protected $casts = [
        'returned'    => 'boolean',
        'fine_amount' => 'decimal:2',
        'fine_paid'   => 'boolean',
        'returned_at' => 'datetime',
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
