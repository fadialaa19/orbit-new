<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchiveCategory extends Model
{
    protected $fillable = ['name'];

    public function documents()
    {
        return $this->hasMany(ArchiveDocument::class, 'category_id');
    }
}
