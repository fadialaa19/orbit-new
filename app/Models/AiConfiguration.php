<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiConfiguration extends Model
{
    protected $fillable = ['system_prompt', 'instructions', 'temperature', 'max_tokens'];
}
