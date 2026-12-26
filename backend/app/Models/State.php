<?php

namespace App\Models;

use Eloquent;

class State extends Eloquent
{
    protected $fillable = ['id', 'name'];

    public function lgas()
    {
        return $this->hasMany(Lga::class, 'state_id');
    }

    public function users()
    {
        return $this->hasMany(\App\User::class, 'state_id');
    }
}
