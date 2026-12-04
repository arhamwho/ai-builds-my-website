<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Source extends Model
{
    protected $guarded = [];

    protected $casts = ['extracted_at' => 'datetime'];

    public function facts()
    {
        return $this->hasMany(Fact::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
