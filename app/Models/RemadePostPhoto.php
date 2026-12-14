<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemadePostPhoto extends Model
{
    public $timestamps = false;

    protected $fillable = ['path', 'position'];
}
