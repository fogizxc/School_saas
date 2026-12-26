<?php

namespace App\Models;

use Eloquent;

class Nationality extends Eloquent
{
    protected $fillable = ['id', 'name'];

    public function users()
    {
        return $this->hasMany(\App\User::class, 'nal_id');
    }
}
