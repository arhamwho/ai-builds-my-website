<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Section;
use App\Services\FactGuard;
use App\Services\SiteGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EditorController extends Controller
{
    public function edit(Project $project)
    {
        return view('project.editor', ['p' => $project, 'sections' => $project->sections->keyBy('key')]);
    }

    public function generate(Project $project, SiteGenerator $gen)
    {
        set_time_limit(180);
        try {
            $gen->generateAll($project);
        } catch (\Throwable $e) {
            return back()->with('error', 'Generation failed: '.$e->getMessage());
        }

        return back()->with('ok', 'Site generated. Edit anything you like.');
    }

    public function update(Request $r, Project $project, string $key, SiteGenerator $gen, FactGuard $guard)
    {
        abort_unless(isset(Section::KEYS[$key]), 404);

        $content = match ($key) {
            'hero' => $r->only(['headline', 'subheadline', 'cta_label']),
            'about' => $r->only(['title', 'body']),
            'contact' => $r->only(['title', 'intro']),
            'services' => [
                'title' => (string) $r->input('title'),
                'items' => collect(preg_split('/\r?\n/', (string) $r->input('items')))
                    ->map(fn ($l) => array_map('trim', array_pad(explode('|', $l, 3), 3, '')))
                    ->filter(fn ($c) => $c[0] !== '')
                    ->map(fn ($c) => ['name' => $c[0], 'price' => $c[1], 'description' => $c[2]])->values()->all(),
            ],
        };
        $content = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $content);

        $bad = $guard->violations($content, $gen->corpus($project));
        Section::updateOrCreate(
            ['project_id' => $project->id, 'key' => $key],
            ['position' => array_search($key, array_keys(Section::KEYS)), 'content' => $content, 'warnings' => $bad ?: null],
        );

        return back()->with('ok', Section::KEYS[$key].' saved.');
    }

    public function regenerate(Request $r, Project $project, string $key, SiteGenerator $gen)
    {
        abort_unless(isset(Section::KEYS[$key]), 404);
        set_time_limit(120);
        try {
            $gen->regenerate($project, $key, $r->input('instruction') ?: null);
        } catch (\Throwable $e) {
            return back()->with('error', 'Regeneration failed: '.$e->getMessage());
        }

        return back()->with('ok', Section::KEYS[$key].' regenerated.');
    }

    public function publish(Request $r, Project $project)
    {
        $r->validate([
            'slug' => ['required', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:60'],
            'theme' => 'required|in:'.implode(',', array_keys(Project::THEMES)),
        ]);
        $slug = $r->input('slug');
        if (Project::where('slug', $slug)->where('id', '!=', $project->id)->exists() || in_array($slug, ['up', 'storage'])) {
            return back()->withInput()->with('error', 'That web address is taken - try another.');
        }
        abort_unless($project->sections()->exists(), 422, 'Generate the site first.');

        $project->update([
            'slug' => $slug, 'theme' => $r->input('theme'), 'status' => 'published',
            'published_at' => $project->published_at ?? now(),
        ]);

        return back()->with('ok', 'Published! Your site is live at '.url("/s/{$slug}"));
    }

    public function unpublish(Project $project)
    {
        $project->update(['status' => 'ready']);

        return back()->with('ok', 'Site unpublished.');
    }

    public function preview(Project $project)
    {
        return view('site.page', $project->siteData());
    }

    public function suggestSlug(Project $p): string
    {
        return Str::slug($p->name.' '.$p->city);
    }
}
