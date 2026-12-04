@extends('layouts.app')
@section('content')

<div class="fade-up mb-10">
  <p class="tag text-accent">Your project</p>
  <h1 class="mt-2 font-display text-4xl font-bold tracking-tight sm:text-5xl">{{ $p->name }} <span class="font-semibold italic text-ink/50">in {{ $p->city }}</span></h1>
  <div class="mt-5 flex max-w-xl flex-wrap items-center gap-2">
    <code class="flex-1 truncate rounded-lg border border-ink/20 bg-white px-3 py-2.5 font-mono text-xs">{{ url()->current() }}</code>
    <button data-copy="{{ url()->current() }}" class="btn-ink rounded-lg px-4 py-2.5 text-sm font-semibold">Copy link</button>
  </div>
  <p class="mt-2 text-xs text-ink/50">This link is your private edit link — bookmark it.</p>
</div>

@if($p->status === 'disambiguate')
<form method="POST" action="{{ route('project.choose', $p) }}" data-busy="Researching the business you picked..." class="card fade-up rounded-2xl p-6 sm:p-8">
  @csrf
  <p class="tag text-accent">One question for you</p>
  <h2 class="mt-2 font-display text-3xl font-bold">Which one is yours?</h2>
  <p class="mt-2 max-w-lg text-[15px] text-ink/70">We found <b>several businesses with this name</b>. We won't guess — please choose the right one.</p>
  <div class="mt-6 space-y-3">
  @foreach($p->candidates as $i => $c)
    <label class="hover-lift flex cursor-pointer gap-3 rounded-xl border border-ink/20 bg-white p-4">
      <input type="radio" name="candidate" value="{{ $i }}" required class="mt-1 h-4 w-4 accent-[#D9480F]">
      <span class="text-sm"><b class="font-display text-base">{{ $c['name'] }}</b> @if($c['category'])<span class="text-ink/50">&middot; {{ $c['category'] }}</span>@endif<br>
        <span class="text-ink/60">{{ $c['address'] ?: 'address unknown' }}</span>
        @if($c['website'])<br><span class="text-accent">{{ $c['website'] }}</span>@endif</span>
    </label>
  @endforeach
    <label class="hover-lift flex cursor-pointer gap-3 rounded-xl border border-dashed border-ink/30 bg-white p-4"><input type="radio" name="candidate" value="none" required class="mt-1 h-4 w-4 accent-[#D9480F]"><span class="text-sm"><b>None of these</b> — use only the links, files and text I gave.</span></label>
  </div>
  <input name="extra_link" placeholder="Optional: link to your business page" class="inp mt-4 text-sm">
  <button class="btn-accent mt-6 rounded-xl px-6 py-3 font-display font-bold">Continue &#8594;</button>
</form>

@elseif($p->status === 'new')
<form method="POST" action="{{ route('project.research', $p) }}" data-busy="Researching..." class="card-soft rounded-2xl p-6">
  @csrf <p class="mb-4 text-ink/70">Research hasn't finished for this project yet.</p>
  <button class="btn-accent rounded-xl px-6 py-3 font-display font-bold">Run research</button>
</form>

@else
<p class="tag fade-up text-ink/50">Step 1 &mdash; What we read</p>
<h2 class="fade-up mt-1 mb-4 font-display text-2xl font-bold">Sources</h2>
<div class="fade-up d1 mb-12 space-y-3">
  @forelse($p->sources as $s)
    <div class="card-soft rounded-xl bg-white p-4 text-sm">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span><b>{{ $s->label }}</b> <span class="tag ml-1 text-ink/40">{{ $s->type }}</span></span>
        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $s->status === 'ok' ? 'bg-emerald-100 text-emerald-800' : ($s->status === 'blocked' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">{{ $s->status === 'ok' ? '✓ read' : $s->status }}</span>
      </div>
      @if($s->note)<div class="mt-1.5 text-ink/60">{{ $s->note }}</div>@endif
      @if(in_array($s->status, ['blocked', 'failed']) && $s->type !== 'search')
        <form method="POST" action="{{ route('project.paste', [$p, $s]) }}" data-busy="Reading what you pasted..." class="mt-3">
          @csrf
          <textarea name="text" rows="3" required placeholder="We couldn't read this (blocked / login wall). Open it yourself and paste the text here." class="inp text-sm"></textarea>
          <button class="btn-ink mt-2 rounded-lg px-4 py-2 text-xs font-semibold">Use pasted text</button>
        </form>
      @endif
    </div>
  @empty <p class="text-sm text-ink/50">No sources yet.</p> @endforelse
</div>

<p class="tag fade-up text-ink/50">Step 2 &mdash; Your say</p>
<h2 class="fade-up mt-1 font-display text-2xl font-bold">Confirm the facts</h2>
<p class="fade-up d1 mb-6 mt-1 max-w-lg text-[15px] text-ink/70">Only what you confirm here reaches your website. Hover a fact to see the exact text it came from.</p>

<form method="POST" action="{{ route('project.facts', $p) }}" class="space-y-5">
  @csrf
  @foreach(\App\Models\Fact::SINGLE as $field => $label)
    @php $g = $groups[$field]; $only = $g['facts']->count() === 1 && ! $g['conflict']; @endphp
    <fieldset class="card-soft fade-up rounded-2xl bg-white p-5 {{ $g['conflict'] ? '!border-accent !border-2' : '' }}">
      <legend class="font-display text-[17px] font-bold">{{ $label }}
        @if($g['conflict'])<span class="ml-2 rounded-full bg-accent px-2.5 py-1 align-middle font-sans text-xs font-semibold text-white">Sources disagree — pick one</span>
        @elseif($g['facts']->isEmpty())<span class="ml-2 rounded-full bg-cream px-2.5 py-1 align-middle font-sans text-xs text-ink/60">Not found — add or skip</span>@endif</legend>
      @foreach($g['facts'] as $f)
        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg px-2 py-1.5 hover:bg-cream" title="Source text: {{ $f->quote }}">
          <input type="radio" name="single[{{ $field }}]" value="{{ $f->id }}" class="mt-1 h-4 w-4 accent-[#D9480F]"
            @checked(old("single.$field") == $f->id || $f->status === 'confirmed' || ($only && $f->status === 'pending' && $f->source?->type !== 'search'))>
          <span class="text-sm">{{ $f->value }} <span class="text-xs text-ink/50">— {{ $f->source_label }}</span>
            @if($f->source?->type === 'search')<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">AI search — verify</span>@endif</span>
        </label>
      @endforeach
      <label class="flex items-center gap-2.5 px-2 py-1.5"><input type="radio" name="single[{{ $field }}]" value="custom" class="h-4 w-4 accent-[#D9480F]">
        <input name="custom[{{ $field }}]" placeholder="Type the correct {{ strtolower($label) }}" class="inp !py-1.5 text-sm"></label>
      <label class="flex cursor-pointer items-center gap-2.5 px-2 py-1.5 text-sm text-ink/50"><input type="radio" name="single[{{ $field }}]" value="skip" class="h-4 w-4 accent-stone-500" @checked($g['facts']->isEmpty())> Leave it out</label>
    </fieldset>
  @endforeach

  @foreach(\App\Models\Fact::MULTI as $field => $label)
    @php $g = $groups[$field]; @endphp
    @if($g['facts']->isNotEmpty())
    <fieldset class="card-soft fade-up rounded-2xl bg-white p-5">
      <legend class="font-display text-[17px] font-bold">{{ $label }}</legend>
      @foreach($g['facts'] as $f)
        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg px-2 py-1.5 hover:bg-cream" title="Source text: {{ $f->quote }}">
          <input type="checkbox" name="multi[]" value="{{ $f->id }}" class="mt-1 h-4 w-4 accent-[#D9480F]"
            @checked($f->status === 'confirmed' || ($f->status === 'pending' && $f->source?->type !== 'search'))>
          <span class="text-sm">{{ $f->value }} <span class="text-xs text-ink/50">— {{ $f->source_label }}</span>
            @if($f->source?->type === 'search')<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">AI search — verify</span>@endif</span>
        </label>
      @endforeach
    </fieldset>
    @endif
  @endforeach

  <fieldset class="card-soft fade-up rounded-2xl bg-white p-5">
    <legend class="font-display text-[17px] font-bold">Add anything we missed</legend>
    <textarea name="extra[description]" rows="2" placeholder="About your business (your own words)" class="inp mb-2.5 text-sm"></textarea>
    <textarea name="extra[service]" rows="3" placeholder="Services / products, one per line — e.g. Haircut | Rs 300" class="inp mb-2.5 text-sm"></textarea>
    <textarea name="extra[other]" rows="2" placeholder="Other facts, one per line (e.g. Family owned since 2009)" class="inp text-sm"></textarea>
  </fieldset>

  <button class="btn-accent rounded-xl px-7 py-3.5 font-display text-base font-bold">Confirm facts &amp; continue &#8594;</button>
</form>
@endif
@endsection
