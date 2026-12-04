<?php

namespace App\Http\Controllers;

use App\Models\Fact;
use App\Models\Project;
use App\Models\Source;
use App\Services\Researcher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function home()
    {
        return view('home');
    }

    public function store(Request $r, Researcher $researcher)
    {
        $data = $r->validate([
            'name' => 'required|string|max:150',
            'city' => 'required|string|max:100',
            'google_url' => 'nullable|url|max:500',
            'social' => 'nullable|string|max:3000',
            'notes' => 'nullable|string|max:20000',
            'files.*' => 'file|max:10240|mimes:pdf,csv,txt,jpg,jpeg,png,webp',
        ]);

        $links = collect(preg_split('/\s+/', trim($data['social'] ?? '')))->filter()
            ->map(fn ($u) => preg_match('#^https?://#i', $u) ? $u : 'https://'.$u)
            ->filter(fn ($u) => filter_var($u, FILTER_VALIDATE_URL))->unique()->values()->all();

        $p = Project::create([
            'ulid' => strtolower((string) Str::ulid()),
            'name' => $data['name'], 'city' => $data['city'],
            'google_url' => $data['google_url'] ?? null,
            'social_links' => $links,
            'theme' => 'terracotta',
        ]);

        if (! empty($data['notes'])) {
            $p->sources()->create(['type' => 'user', 'label' => 'Pasted by you', 'status' => 'ok', 'text' => $data['notes']]);
        }
        foreach ($r->file('files', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
            $type = $isImage ? 'image' : ($ext === 'pdf' ? 'pdf' : 'doc');
            $path = $file->store("uploads/{$p->ulid}", $isImage ? 'public' : 'local');
            $p->sources()->create(['type' => $type, 'label' => $file->getClientOriginalName(), 'path' => $path]);
        }

        return $this->research($p, $researcher);
    }

    public function research(Project $project, Researcher $researcher)
    {
        try {
            $researcher->run($project);
        } catch (\Throwable $e) {
            return redirect()->route('project.show', $project)->with('error', 'Research stopped: '.$e->getMessage());
        }

        return redirect()->route('project.show', $project);
    }

    public function show(Project $project)
    {
        $project->load('sources');
        $groups = [];
        foreach (array_merge(array_keys(Fact::SINGLE), array_keys(Fact::MULTI)) as $field) {
            $facts = $project->facts()->where('field', $field)->with('source')->get();
            $distinct = $facts->map(fn ($f) => Fact::normalize($field, $f->value))->unique()->count();
            $groups[$field] = ['facts' => $facts, 'conflict' => isset(Fact::SINGLE[$field]) && $distinct > 1];
        }

        return view('project.show', ['p' => $project, 'groups' => $groups]);
    }

    public function choose(Request $r, Project $project, Researcher $researcher)
    {
        $idx = $r->input('candidate');
        $cands = $project->candidates ?? [];

        if ($idx === 'none' || ! isset($cands[(int) $idx])) {
            $project->selected_candidate = ['none' => true];
        } else {
            $project->selected_candidate = $cands[(int) $idx];
        }
        $project->status = 'new';
        $project->save();

        if ($r->filled('extra_link') && filter_var($r->input('extra_link'), FILTER_VALIDATE_URL)) {
            $project->sources()->firstOrCreate(['url' => $r->input('extra_link')], ['type' => 'web', 'label' => 'Link you added']);
        }

        return $this->research($project, $researcher);
    }

    /** User pastes the text of a source we couldn't read (blocked social page etc.). */
    public function paste(Request $r, Project $project, Source $source, Researcher $researcher)
    {
        abort_unless($source->project_id === $project->id, 404);
        $r->validate(['text' => 'required|string|max:20000']);
        $source->update(['status' => 'ok', 'text' => $r->input('text'), 'note' => 'Pasted by you', 'extracted_at' => null]);

        try {
            $researcher->extractAll($project);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Thanks - facts extracted from what you pasted.');
    }

    public function facts(Request $r, Project $project)
    {
        $single = $r->input('single', []);
        $custom = $r->input('custom', []);
        $multi = array_map('intval', $r->input('multi', []));

        // Disagreeing sources must be resolved explicitly - we never pick for the user.
        $unresolved = [];
        foreach (Fact::SINGLE as $field => $label) {
            $facts = $project->facts()->where('field', $field)->get();
            $distinct = $facts->map(fn ($f) => Fact::normalize($field, $f->value))->unique()->count();
            if ($distinct > 1 && empty($single[$field])) {
                $unresolved[] = $label;
            }
        }
        if ($unresolved) {
            return back()->withInput()->with('error', 'Your sources disagree on: '.implode(', ', $unresolved).'. Please pick the correct one.');
        }

        $project->facts()->where('status', 'confirmed')->update(['status' => 'rejected']);
        $project->facts()->where('status', 'pending')->update(['status' => 'rejected']);

        foreach (Fact::SINGLE as $field => $label) {
            $choice = $single[$field] ?? 'skip';
            if ($choice === 'custom') {
                $val = trim($custom[$field] ?? '');
                if ($val !== '') {
                    $this->userFact($project, $field, $val);
                }
            } elseif (is_numeric($choice)) {
                $project->facts()->where('id', $choice)->where('field', $field)->update(['status' => 'confirmed']);
            }
        }
        $project->facts()->whereIn('id', $multi)->whereIn('field', array_keys(Fact::MULTI))->update(['status' => 'confirmed']);

        foreach (['description' => false, 'service' => true, 'other' => true] as $field => $perLine) {
            $text = trim((string) $r->input("extra.$field"));
            foreach ($perLine ? preg_split('/\r?\n/', $text) : [$text] as $line) {
                if (trim($line) !== '') {
                    $this->userFact($project, $field, trim($line));
                }
            }
        }

        return redirect()->route('editor.edit', $project)->with('ok', 'Facts confirmed. Generate your site below.');
    }

    private function userFact(Project $p, string $field, string $value): void
    {
        $norm = Fact::normalize($field, $value);
        $existing = $p->facts()->where('field', $field)->get()->first(fn ($f) => Fact::normalize($field, $f->value) === $norm);
        if ($existing) {
            $existing->update(['status' => 'confirmed']);

            return;
        }
        $p->facts()->create(['field' => $field, 'value' => $value, 'source_label' => 'You', 'origin' => 'user', 'status' => 'confirmed']);
    }
}
