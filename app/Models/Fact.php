<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fact extends Model
{
    protected $guarded = [];

    /** Fields where only one value makes sense, so disagreeing sources must be resolved by the user. */
    public const SINGLE = ['phone' => 'Phone', 'email' => 'Email', 'address' => 'Address', 'hours' => 'Opening hours'];

    public const MULTI = [
        'description' => 'About / description',
        'service' => 'Services & prices',
        'social' => 'Social links',
        'other' => 'Other facts',
    ];

    public function source()
    {
        return $this->belongsTo(Source::class);
    }

    public static function normalize(string $field, string $value): string
    {
        $v = trim($value);

        return match ($field) {
            'phone' => preg_replace('/\D+/', '', $v),
            'email' => mb_strtolower($v),
            default => mb_strtolower(preg_replace('/\s+/', ' ', $v)),
        };
    }
}
