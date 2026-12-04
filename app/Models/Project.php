<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $guarded = [];

    protected $casts = [
        'social_links' => 'array',
        'candidates' => 'array',
        'selected_candidate' => 'array',
        'published_at' => 'datetime',
    ];

    public const THEMES = [
        'terracotta' => '#C2410C',
        'forest' => '#2F6B4F',
        'ocean' => '#1D5C8C',
        'plum' => '#7A3E6E',
        'charcoal' => '#2B2B2B',
    ];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    public function confirmedFacts()
    {
        return $this->facts()->where('status', 'confirmed')->get();
    }

    /** Everything the public template needs. Contact details come straight from confirmed facts, never from the AI. */
    public function siteData(): array
    {
        $facts = $this->confirmedFacts();
        $one = fn (string $f) => $facts->firstWhere('field', $f)?->value;

        return [
            'project' => $this,
            'accent' => self::THEMES[$this->theme] ?? self::THEMES['terracotta'],
            'contact' => [
                'phone' => $one('phone'),
                'email' => $one('email'),
                'address' => $one('address'),
                'hours' => $one('hours'),
            ],
            'socials' => $facts->where('field', 'social')->pluck('value')->all(),
            'images' => $this->sources()->where('type', 'image')->get()
                ->map(fn ($s) => '/storage/'.$s->path)->all(),
            'sections' => $this->sections->keyBy('key')->map(fn ($s) => $s->content)->all(),
        ];
    }
}
