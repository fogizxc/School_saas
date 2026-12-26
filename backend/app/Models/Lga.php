<?php

namespace App\Models;

use Eloquent;

class Lga extends Eloquent
{
    protected $fillable = ['id', 'state_id', 'name'];

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function users()
    {
        return $this->hasMany(\App\User::class, 'lga_id');
    }
}
