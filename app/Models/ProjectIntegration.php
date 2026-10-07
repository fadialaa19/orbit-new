<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectIntegration extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['secret'];

    protected $casts = ['secret' => 'encrypted', 'is_active' => 'boolean'];
}
