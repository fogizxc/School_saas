<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class PrincipalAnnouncement extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'author_id',
        'author_name',
        'title',
        'message',
        'audience',
        'priority',
        'is_active',
        'require_acknowledgement',
        'attachment_path',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
