<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $guarded = [];

    protected $casts = ['content' => 'array', 'warnings' => 'array'];

    public const KEYS = [
        'hero' => 'Hero',
        'about' => 'About',
        'services' => 'Services & prices',
        'contact' => 'Contact intro',
    ];
}
