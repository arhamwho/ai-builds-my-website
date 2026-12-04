@extends('layouts.app')
@section('content')
@php
    $confirmed = $p->facts()->where('status', 'confirmed')->count();
    $svc = isset($sections['services'])
        ? collect($sections['services']->content['items'] ?? [])->map(fn ($i) => trim(($i['name'] ?? '').' | '.($i['price'] ?? '').' | '.($i['description'] ?? ''), ' |'))->implode("\n")
        : '';
@endphp

<p class="tag fade-up text-accent">Step 3 &mdash; Make it yours</p>
<h1 class="fade-up mt-2 mb-8 font-display text-4xl font-bold tracking-tight">{{ $p->name }}</h1>

@if($sections->isEmpty())
<div class="card fade-up mx-auto max-w-xl rounded-2xl p-8 text-center sm:p-10">
  <p class="tag text-ink/50">Ready when you are</p>
  <h2 class="mt-2 font-display text-3xl font-bold">Generate your website</h2>
  <p class="mx-auto mt-3 max-w-md text-[15px] leading-relaxed text-ink/70">You've confirmed <b>{{ $confirmed }} facts</b>. The AI sees <i>only</i> these and is told never to add anything else. Missing something? <a class="font-semibold text-accent underline underline-offset-2" href="{{ route('project.show', $p) }}">go back and add it</a>.</p>
  <form method="POST" action="{{ route('editor.generate', $p) }}" data-busy="AI is writing your website from your confirmed facts..." class="mt-7">@csrf
    <button class="btn-accent rounded-xl px-8 py-3.5 font-display text-base font-bold">Generate &#8594;</button>
  </form>
</div>
@else
<div class="grid items-start gap-8 lg:grid-cols-2">
  <div class="space-y-6">
    @foreach(\App\Models\Section::KEYS as $key => $label)
      @php $s = $sections[$key] ?? null; $c = $s?->content ?? []; @endphp
      <section class="fade-up border-t-2 border-ink pt-4">
        <div class="mb-3 flex items-baseline justify-between">
          <h3 class="font-display text-xl font-bold">{{ $label }}</h3>
          <span class="tag text-ink/40">{{ $key }}</span>
        </div>
        @if($s?->warnings)
          <div class="mb-3 rounded-lg border-l-4 border-amber-500 bg-amber-50 p-3 text-sm text-amber-900">Not found in your confirmed facts: <b>{{ implode(', ', $s->warnings) }}</b>. Please verify or remove.</div>
        @endif
        <form method="POST" action="{{ route('editor.update', [$p, $key]) }}" class="space-y-2.5">
          @csrf
          @if($key === 'hero')
            <input name="headline" value="{{ $c['headline'] ?? '' }}" placeholder="Headline" class="inp">
            <input name="subheadline" value="{{ $c['subheadline'] ?? '' }}" placeholder="Subheadline" class="inp">
            <input name="cta_label" value="{{ $c['cta_label'] ?? '' }}" placeholder="Button label" class="inp">
          @elseif($key === 'about')
            <input name="title" value="{{ $c['title'] ?? '' }}" placeholder="Title" class="inp">
            <textarea name="body" rows="5" class="inp">{{ $c['body'] ?? '' }}</textarea>
          @elseif($key === 'services')
            <input name="title" value="{{ $c['title'] ?? '' }}" placeholder="Title" class="inp">
            <textarea name="items" rows="6" class="inp font-mono text-sm" placeholder="Name | Price | Description (one per line)">{{ $svc }}</textarea>
          @else
            <input name="title" value="{{ $c['title'] ?? '' }}" placeholder="Title" class="inp">
            <textarea name="intro" rows="2" class="inp">{{ $c['intro'] ?? '' }}</textarea>
          @endif
          <button class="btn-ink rounded-lg px-4 py-2 text-sm font-semibold">Save</button>
        </form>
        <form method="POST" action="{{ route('editor.regenerate', [$p, $key]) }}" data-busy="Rewriting this section with AI..." class="mt-3 flex gap-2">
          @csrf
          <input name="instruction" placeholder="Ask for a different tone, e.g. more formal" class="inp !py-2 text-sm">
          <button class="btn-accent whitespace-nowrap rounded-lg px-4 py-2 text-sm font-semibold">Regenerate</button>
        </form>
      </section>
    @endforeach
    <p class="text-sm text-ink/55">Phone, email, address and hours come straight from your confirmed facts — the AI never writes them. <a class="font-semibold text-accent underline underline-offset-2" href="{{ route('project.show', $p) }}">Change them here</a>.</p>
  </div>

  <div class="space-y-6 lg:sticky lg:top-6">
    <section class="card rounded-2xl p-6">
      <h3 class="font-display text-xl font-bold">Publish</h3>
      <form method="POST" action="{{ route('editor.publish', $p) }}" class="mt-4 space-y-4">
        @csrf
        <label class="block text-sm font-medium">Web address
          <span class="mt-2 flex items-center gap-2"><span class="shrink-0 font-mono text-xs text-ink/50">{{ url('/s') }}/</span>
          <input name="slug" value="{{ old('slug', $p->slug ?: \Illuminate\Support\Str::slug($p->name.' '.$p->city)) }}" class="inp"></span></label>
        <div class="text-sm font-medium">Colour
          <div class="mt-2 flex flex-wrap gap-2">
            @foreach(\App\Models\Project::THEMES as $t => $hex)
              <label class="cursor-pointer" title="{{ ucfirst($t) }}">
                <input type="radio" name="theme" value="{{ $t }}" class="peer sr-only" @checked($p->theme === $t || (! isset(\App\Models\Project::THEMES[$p->theme]) && $loop->first))>
                <span class="flex items-center gap-2 rounded-full border-[1.5px] border-ink/15 bg-white py-1.5 pl-1.5 pr-3 text-xs font-semibold transition peer-checked:border-ink peer-checked:shadow-[2px_2px_0_#17130E]">
                  <span class="h-5 w-5 rounded-full" style="background: {{ $hex }}"></span>{{ ucfirst($t) }}</span>
              </label>
            @endforeach
          </div>
        </div>
        <button class="btn-ink w-full rounded-xl px-5 py-3 font-display font-bold">{{ $p->status === 'published' ? 'Update live site' : 'Publish site' }}</button>
      </form>
      @if($p->status === 'published')
        <p class="mt-4 break-all text-sm">Live: <a class="font-semibold text-accent underline underline-offset-2" target="_blank" href="{{ route('site.public', $p->slug) }}">{{ url('/s/'.$p->slug) }}</a></p>
        <form method="POST" action="{{ route('editor.unpublish', $p) }}" class="mt-2">@csrf<button class="text-sm font-medium text-accent underline underline-offset-2">Unpublish</button></form>
      @endif
    </section>
    <section class="card overflow-hidden rounded-2xl">
      <div class="flex items-center justify-between border-b border-ink/10 bg-white px-4 py-2.5 text-xs text-ink/50">
        <span class="tag">Live preview</span><span>Save, then refresh</span>
      </div>
      <iframe src="{{ route('editor.preview', $p) }}" class="h-[720px] w-full bg-white"></iframe>
    </section>
  </div>
</div>
@endif
@endsection
