<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectApplicationReview extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['scores' => 'array'];
}
