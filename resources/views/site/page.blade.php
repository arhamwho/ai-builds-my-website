@php
    $hero = $sections['hero'] ?? []; $about = $sections['about'] ?? []; $services = $sections['services'] ?? []; $cintro = $sections['contact'] ?? [];
    $items = $services['items'] ?? [];
    $hasContact = collect($contact)->filter()->isNotEmpty();
    $tel = $contact['phone'] ? preg_replace('/[^\d+]/', '', $contact['phone']) : null;
    $cta = $hero['cta_label'] ?? 'Contact us';
    $initial = mb_strtoupper(mb_substr($project->name, 0, 1));
@endphp
<!doctype html>
<html lang="en" class="scroll-smooth">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $project->name }} · {{ $project->city }}</title>
@if(! empty($hero['subheadline']))<meta name="description" content="{{ $hero['subheadline'] }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,700;1,9..144,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif'],display:['Fraunces','serif']},colors:{ink:'#17130E',paper:'#FBF7EF',cream:'#F3EDE2',accent:'var(--accent)'}}}}</script>
<style>
:root{--accent:{{ $accent }}}
body{font-family:Inter,sans-serif}
.reveal{opacity:0;transform:translateY(16px);transition:opacity .7s cubic-bezier(.2,.7,.2,1),transform .7s cubic-bezier(.2,.7,.2,1)}
.reveal.in{opacity:1;transform:none}
.tint{background:color-mix(in srgb,var(--accent) 9%,#FBF7EF)}
.ring-a{border-color:color-mix(in srgb,var(--accent) 35%,transparent)}
.svc{transition:padding .25s, background .25s}.svc:hover{padding-left:1rem;background:color-mix(in srgb,var(--accent) 6%,#fff)}
figure img{transition:transform .7s cubic-bezier(.2,.7,.2,1)}figure:hover img{transform:scale(1.04)}
::selection{background:var(--accent);color:#fff}
</style>
</head>
<body class="bg-paper text-ink antialiased">

<header class="sticky top-0 z-30 border-b border-ink/10 bg-paper/90 backdrop-blur">
  <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4">
    <a href="#top" class="flex items-center gap-2.5">
      <span class="grid h-9 w-9 place-items-center rounded-full bg-accent font-display text-lg font-bold text-white">{{ $initial }}</span>
      <span class="font-display text-lg font-bold tracking-tight">{{ $project->name }}</span>
    </a>
    <nav class="hidden items-center gap-7 text-sm font-medium text-ink/70 md:flex">
      @if(! empty($about['body']))<a class="hover:text-ink" href="#about">About</a>@endif
      @if($items)<a class="hover:text-ink" href="#services">Services</a>@endif
      @if(count($images) > 1)<a class="hover:text-ink" href="#gallery">Gallery</a>@endif
      @if($hasContact)<a class="hover:text-ink" href="#contact">Contact</a>@endif
    </nav>
    @if($hasContact)<a href="#contact" class="hidden rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-paper transition hover:bg-accent sm:inline-block">{{ $cta }}</a>@endif
  </div>
</header>

{{-- HERO --}}
<section id="top" class="mx-auto grid max-w-6xl items-center gap-12 px-5 pb-20 pt-14 sm:pt-20 lg:grid-cols-[1.25fr_1fr]">
  <div>
    <p class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[.2em] text-accent"><span class="h-px w-8 bg-accent"></span>{{ $project->city }}</p>
    <h1 class="mt-5 font-display text-5xl font-bold leading-[1.02] tracking-tight sm:text-7xl">{{ $hero['headline'] ?? $project->name }}</h1>
    @if(! empty($hero['subheadline']))<p class="mt-6 max-w-lg text-lg leading-relaxed text-ink/70">{{ $hero['subheadline'] }}</p>@endif
    @if($hasContact)
    <div class="mt-9 flex flex-wrap gap-3">
      <a href="#contact" class="rounded-full bg-accent px-7 py-3.5 font-semibold text-white shadow-[0_10px_24px_-10px_var(--accent)] transition hover:-translate-y-0.5">{{ $cta }}</a>
      @if($tel)<a href="tel:{{ $tel }}" class="rounded-full border-[1.5px] border-ink/80 px-7 py-3.5 font-semibold transition hover:bg-ink hover:text-paper">Call {{ $contact['phone'] }}</a>@endif
    </div>
    @endif
  </div>

  <div class="relative">
    @if($images)
      <figure class="overflow-hidden rounded-[1.75rem]"><img src="{{ $images[0] }}" alt="{{ $project->name }}" class="aspect-[4/5] w-full object-cover"></figure>
    @else
      <div class="tint relative hidden aspect-[4/5] place-items-center lg:grid overflow-hidden rounded-[1.75rem] border ring-a" style="background-image:radial-gradient(color-mix(in srgb,var(--accent) 22%,transparent) 1.2px,transparent 1.2px);background-size:22px 22px">
        <div class="text-center">
          <div class="mx-auto grid h-44 w-44 place-items-center rounded-full bg-accent font-display text-8xl font-bold text-white shadow-[0_24px_50px_-20px_var(--accent)]">{{ $initial }}</div>
          <p class="mt-6 font-display text-2xl font-bold">{{ $project->name }}</p>
          <p class="mt-1 text-xs font-semibold uppercase tracking-[.2em] text-accent">{{ $project->city }}</p>
        </div>
      </div>
    @endif
    @if($contact['hours'] || $contact['address'] || $contact['phone'])
    <div class="relative rounded-2xl bg-white p-5 shadow-[0_20px_40px_-18px_rgba(23,19,14,.35)] {{ $images ? '-mt-12 mx-4' : '' }} lg:absolute lg:-bottom-8 lg:right-[-1.25rem] lg:mx-0 lg:mt-0 lg:w-72">
      @if($contact['hours'])<p class="text-[11px] font-semibold uppercase tracking-[.18em] text-ink/45">Open</p><p class="mt-0.5 whitespace-pre-line text-sm font-semibold">{{ $contact['hours'] }}</p>@endif
      @if($contact['address'])<p class="mt-3 text-[11px] font-semibold uppercase tracking-[.18em] text-ink/45">Find us</p><p class="mt-0.5 text-sm font-semibold">{{ $contact['address'] }}</p>@endif
      @if($tel)<a href="tel:{{ $tel }}" class="mt-4 flex items-center justify-between rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white"><span>{{ $contact['phone'] }}</span><span>&#8594;</span></a>@endif
    </div>
    @endif
  </div>
</section>

{{-- ABOUT --}}
@if(! empty($about['body']))
<section id="about" class="mt-10 border-t border-ink/10">
  <div class="reveal mx-auto grid max-w-6xl gap-8 px-5 py-24 md:grid-cols-[240px_1fr]">
    <p class="text-xs font-semibold uppercase tracking-[.2em] text-accent">About</p>
    <div>
      <h2 class="font-display text-4xl font-bold tracking-tight sm:text-5xl">{{ $about['title'] ?? 'About us' }}</h2>
      <p class="mt-6 max-w-2xl whitespace-pre-line font-display text-2xl font-medium leading-[1.45] text-ink/80">{{ $about['body'] }}</p>
    </div>
  </div>
</section>
@endif

{{-- SERVICES --}}
@if($items)
<section id="services" class="bg-white">
  <div class="mx-auto max-w-6xl px-5 py-24">
    <div class="reveal grid gap-8 md:grid-cols-[240px_1fr]">
      <div>
        <p class="text-xs font-semibold uppercase tracking-[.2em] text-accent">Menu &amp; prices</p>
        <h2 class="mt-3 font-display text-4xl font-bold tracking-tight">{{ $services['title'] ?? 'Services' }}</h2>
      </div>
      <div class="border-t-2 border-ink">
        @foreach($items as $i)
        <div class="svc border-b border-ink/10 px-1 py-5">
          <div class="flex items-baseline gap-3">
            <h3 class="font-display text-xl font-bold">{{ $i['name'] }}</h3>
            @if(! empty($i['price']))<span class="flex-1 -translate-y-1 border-b-2 border-dotted border-ink/20"></span><span class="whitespace-nowrap font-display text-xl font-bold text-accent">{{ $i['price'] }}</span>@endif
          </div>
          @if(! empty($i['description']))<p class="mt-1.5 max-w-xl text-[15px] text-ink/60">{{ $i['description'] }}</p>@endif
        </div>
        @endforeach
      </div>
    </div>
  </div>
</section>
@endif

{{-- GALLERY --}}
@if(count($images) > 1)
<section id="gallery" class="mx-auto max-w-6xl px-5 py-24">
  <div class="reveal mb-10 flex items-end justify-between gap-4">
    <h2 class="font-display text-4xl font-bold tracking-tight">A look inside</h2>
    <p class="text-xs font-semibold uppercase tracking-[.2em] text-accent">Gallery</p>
  </div>
  <div class="grid auto-rows-[200px] grid-cols-2 gap-3 md:auto-rows-[240px] md:grid-cols-4">
    @foreach($images as $k => $img)
      <figure class="reveal overflow-hidden rounded-2xl {{ $k % 5 === 0 ? 'col-span-2 row-span-2' : '' }}"><img src="{{ $img }}" alt="{{ $project->name }}" class="h-full w-full object-cover"></figure>
    @endforeach
  </div>
</section>
@endif

{{-- CONTACT --}}
@if($hasContact)
<section id="contact" class="bg-ink text-paper">
  <div class="reveal mx-auto grid max-w-6xl gap-12 px-5 py-24 md:grid-cols-2">
    <div>
      <p class="text-xs font-semibold uppercase tracking-[.2em] text-accent">Contact</p>
      <h2 class="mt-3 font-display text-5xl font-bold leading-[1.05] tracking-tight">{{ $cintro['title'] ?? 'Get in touch' }}</h2>
      @if(! empty($cintro['intro']))<p class="mt-5 max-w-md text-lg text-paper/65">{{ $cintro['intro'] }}</p>@endif
      <dl class="mt-10 space-y-6">
        @if($contact['phone'])<div><dt class="text-[11px] font-semibold uppercase tracking-[.2em] text-paper/45">Phone</dt><dd class="mt-1"><a href="tel:{{ $tel }}" class="font-display text-3xl font-bold decoration-accent decoration-2 underline-offset-[6px] hover:underline">{{ $contact['phone'] }}</a></dd></div>@endif
        @if($contact['email'])<div><dt class="text-[11px] font-semibold uppercase tracking-[.2em] text-paper/45">Email</dt><dd class="mt-1"><a href="mailto:{{ $contact['email'] }}" class="break-all font-display text-2xl font-bold decoration-accent decoration-2 underline-offset-[6px] hover:underline">{{ $contact['email'] }}</a></dd></div>@endif
        @if($contact['hours'])<div><dt class="text-[11px] font-semibold uppercase tracking-[.2em] text-paper/45">Hours</dt><dd class="mt-1 whitespace-pre-line text-lg">{{ $contact['hours'] }}</dd></div>@endif
      </dl>
      @if($socials)
      <div class="mt-9 flex flex-wrap gap-2">
        @foreach($socials as $s)
          @if(preg_match('#^https?://#i', $s))<a class="rounded-full border border-paper/25 px-4 py-2 text-sm font-medium transition hover:border-paper hover:bg-paper hover:text-ink" rel="noopener" target="_blank" href="{{ $s }}">{{ preg_replace('/^www\./', '', parse_url($s, PHP_URL_HOST)) }}</a>@endif
        @endforeach
      </div>
      @endif
    </div>
    <div>
      @if($contact['address'])
        <div class="overflow-hidden rounded-2xl border border-paper/15">
          <iframe title="Map" loading="lazy" class="h-80 w-full grayscale-[.35]" src="https://maps.google.com/maps?q={{ urlencode($project->name.', '.$contact['address']) }}&output=embed"></iframe>
          <div class="flex items-center justify-between gap-4 bg-paper/5 px-5 py-4">
            <p class="text-sm">{{ $contact['address'] }}</p>
            <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($project->name.', '.$contact['address']) }}" class="whitespace-nowrap text-sm font-semibold text-accent hover:underline">Directions &#8599;</a>
          </div>
        </div>
      @else
        <div class="grid h-full min-h-[18rem] place-items-center rounded-2xl border border-paper/15 p-8 text-center">
          <p class="font-display text-7xl font-bold text-accent">{{ $initial }}</p>
        </div>
      @endif
    </div>
  </div>
</section>
@endif

<footer class="bg-ink pb-24 pt-2 text-paper/45 md:pb-8">
  <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 border-t border-paper/10 px-5 pt-6 text-sm">
    <span>&copy; {{ date('Y') }} {{ $project->name }}, {{ $project->city }}</span>
    <a href="#top" class="hover:text-paper">Back to top &#8593;</a>
  </div>
</footer>

@if($tel)
<a href="tel:{{ $tel }}" class="fixed inset-x-4 bottom-4 z-40 flex items-center justify-center gap-2 rounded-full bg-accent py-3.5 font-semibold text-white shadow-[0_12px_30px_-10px_rgba(0,0,0,.5)] md:hidden">Call {{ $contact['phone'] }}</a>
@endif

<script>const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.1});document.querySelectorAll('.reveal').forEach(el=>io.observe(el))</script>
</body></html>
