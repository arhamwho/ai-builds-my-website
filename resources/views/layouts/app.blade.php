<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'AI Builds My Website')</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,700;1,9..144,600&family=Inter:wght@400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif'],display:['Fraunces','serif'],mono:['Space Mono','monospace']},colors:{paper:'#FBF7EF',cream:'#F3EDE2',ink:'#17130E',accent:'#D9480F'}}}}</script>
<style>
  body{background:#FBF7EF;color:#17130E;font-family:Inter,sans-serif}
  ::selection{background:#D9480F;color:#fff}
  .dots{background-image:radial-gradient(#17130E22 1px,transparent 1px);background-size:18px 18px}
  .card{background:#fff;border:1.5px solid #17130E;box-shadow:5px 5px 0 #17130E}
  .card-soft{background:#fff;border:1px solid #E3DCCB}
  .btn-ink{background:#17130E;color:#FBF7EF;transition:.2s}.btn-ink:hover{background:#D9480F;transform:translate(-1px,-1px);box-shadow:3px 3px 0 #17130E}
  .btn-accent{background:#D9480F;color:#fff;transition:.2s}.btn-accent:hover{background:#17130E;transform:translate(-1px,-1px);box-shadow:3px 3px 0 #D9480F}
  .inp{width:100%;border-radius:.65rem;border:1.5px solid #D8CFBB;background:#fff;padding:.65rem .9rem;color:#17130E;outline:none;transition:.15s;font-size:.95rem}
  .inp::placeholder{color:#A79B86}.inp:focus{border-color:#17130E;box-shadow:3px 3px 0 #17130E}
  .inp option{background:#fff;color:#17130E}
  input[type=file].inp::file-selector-button{background:#17130E;color:#FBF7EF;border:0;border-radius:.45rem;padding:.35rem .8rem;margin-right:.6rem;cursor:pointer;font-size:.85rem}
  .fade-up{animation:fadeUp .55s cubic-bezier(.2,.7,.2,1) both}@keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
  .d1{animation-delay:.07s}.d2{animation-delay:.14s}.d3{animation-delay:.21s}
  .tag{font-family:'Space Mono',monospace;font-size:.68rem;letter-spacing:.14em;text-transform:uppercase}
  .hl{background:linear-gradient(transparent 62%,#FFCDB8 62%);padding:0 .1em}
  .hover-lift{transition:.2s}.hover-lift:hover{transform:translate(-2px,-2px);box-shadow:7px 7px 0 #17130E}
  legend{padding:0 .4rem}
</style>
</head>
<body class="min-h-screen">
<header class="border-b-2 border-ink bg-paper">
  <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-5 py-4">
    <a href="{{ route('home') }}" class="flex items-center gap-3">
      <span class="grid h-9 w-9 place-items-center bg-ink font-display text-lg font-bold text-paper">A.</span>
      <span class="font-display text-xl font-bold tracking-tight">AI Builds My Website</span>
    </a>
    @isset($p)
    <nav class="flex flex-wrap items-center gap-2 text-sm font-medium">
      <a class="rounded-full border border-ink/20 px-3.5 py-1.5 transition hover:border-ink hover:bg-white" href="{{ route('project.show', $p) }}">1 — Sources &amp; facts</a>
      <a class="rounded-full border border-ink/20 px-3.5 py-1.5 transition hover:border-ink hover:bg-white" href="{{ route('editor.edit', $p) }}">2 — Edit &amp; publish</a>
      @if($p->status === 'published')<a class="rounded-full bg-ink px-3.5 py-1.5 text-paper transition hover:bg-accent" href="{{ route('site.public', $p->slug) }}" target="_blank">Live site &#8594;</a>@endif
    </nav>
    @endisset
  </div>
</header>

<main class="mx-auto max-w-6xl px-5 py-10 sm:py-16">
  @if(session('ok'))<div class="card-soft fade-up mb-6 border-l-4 !border-l-emerald-600 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ session('ok') }}</div>@endif
  @if(session('error'))<div class="card-soft fade-up mb-6 border-l-4 !border-l-accent bg-orange-50 px-4 py-3 text-sm font-medium text-orange-900">{{ session('error') }}</div>@endif
  @if($errors->any())<div class="card-soft fade-up mb-6 border-l-4 !border-l-accent bg-orange-50 px-4 py-3 text-sm font-medium text-orange-900">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>

<footer class="border-t border-ink/15 py-8 text-center">
  <p class="tag text-ink/50">Built with Laravel + MySQL + Gemini &mdash; never invents facts</p>
</footer>

<div id="busy" class="fixed inset-0 z-50 hidden items-center justify-center bg-paper/85 backdrop-blur-sm">
  <div class="card max-w-sm rounded-2xl p-8 text-center">
    <div class="mx-auto mb-4 h-9 w-9 animate-spin rounded-full border-[3px] border-ink/15 border-t-accent"></div>
    <div id="busy-msg" class="font-display text-lg font-bold">Working...</div>
    <p class="mt-1 text-sm text-ink/60">Reading your sources. This can take up to a minute.</p>
  </div>
</div>
<script>
  document.querySelectorAll('form[data-busy]').forEach(f=>f.addEventListener('submit',()=>{document.getElementById('busy-msg').textContent=f.dataset.busy;const b=document.getElementById('busy');b.classList.remove('hidden');b.classList.add('flex');}));
  document.querySelectorAll('[data-copy]').forEach(b=>b.addEventListener('click',()=>{navigator.clipboard.writeText(b.dataset.copy);b.textContent='Copied';setTimeout(()=>b.textContent='Copy link',1600);}));
</script>
@yield('scripts')
</body></html>
