<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BoardDepartment extends Model
{
    public const DEPARTMENTS = ['production', 'fc'];

    protected $fillable = ['member_id', 'department'];
}
