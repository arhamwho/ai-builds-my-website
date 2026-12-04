@extends('layouts.app')
@section('content')

{{-- HERO --}}
<section class="grid items-center gap-14 lg:grid-cols-[1.05fr_1fr]">
  <div class="fade-up">
    <p class="tag text-accent">For local businesses</p>
    <h1 class="mt-4 font-display text-5xl font-bold leading-[1.02] tracking-tight sm:text-[4.2rem]">Your business,<br>on the internet.<br><em class="hl font-semibold">In minutes.</em></h1>
    <p class="mt-6 max-w-md text-lg leading-relaxed text-ink/70">Share what you already have: a name, a link, a price list, a few photos. We turn it into a website, and we ask you whenever we're unsure.</p>
    <div class="mt-8 flex flex-wrap items-center gap-4">
      <a href="#intake" class="btn-accent rounded-xl px-6 py-3.5 font-display text-base font-bold">Build my website &#8594;</a>
      <a href="#rule" class="text-sm font-semibold underline decoration-ink/30 underline-offset-4 hover:decoration-ink">How we avoid made-up facts</a>
    </div>
  </div>

  {{-- Product mock: a generated site with review notes --}}
  <div class="fade-up d1 relative mx-auto w-full max-w-md lg:max-w-none">
    <div class="card rotate-[1.2deg] overflow-hidden rounded-2xl">
      <div class="flex items-center gap-2 border-b-[1.5px] border-ink bg-cream px-3 py-2.5">
        <span class="h-2.5 w-2.5 rounded-full border-[1.5px] border-ink"></span><span class="h-2.5 w-2.5 rounded-full border-[1.5px] border-ink"></span><span class="h-2.5 w-2.5 rounded-full border-[1.5px] border-ink"></span>
        <span class="ml-2 flex-1 truncate rounded-md border border-ink/20 bg-white px-2.5 py-1 font-mono text-[11px] text-ink/60">yoursite.in/s/kulhad-chai-house</span>
      </div>
      <div class="bg-paper p-6 sm:p-7">
        <p class="text-[10px] font-semibold uppercase tracking-[.2em] text-accent">Pune</p>
        <h3 class="mt-1.5 font-display text-3xl font-bold leading-tight">Kulhad Chai House</h3>
        <p class="mt-1.5 text-sm text-ink/60">Freshly brewed chai and snacks, made to order.</p>
        <div class="mt-5 border-y-[1.5px] border-ink">
          @foreach([['Masala Chai','Rs 40'],['Cutting Chai','Rs 25'],['Bun Maska','Rs 35'],['Masala Maggi','Rs 90']] as [$n,$pr])
          <div class="flex items-baseline border-b border-ink/10 py-2.5 last:border-0"><span class="font-display font-bold">{{$n}}</span><span class="mx-3 flex-1 -translate-y-1 border-b-2 border-dotted border-ink/20"></span><span class="font-display font-bold text-accent">{{$pr}}</span></div>
          @endforeach
        </div>
        <div class="mt-5 flex gap-2">
          <span class="rounded-full bg-ink px-4 py-2 text-xs font-semibold text-paper">Call 98220 44556</span>
          <span class="rounded-full border-[1.5px] border-ink px-4 py-2 text-xs font-semibold">Open 8am – 11pm</span>
        </div>
      </div>
    </div>
    <div class="absolute -top-9 right-2 w-48 rotate-[4deg] border-[1.5px] border-ink bg-[#FFF1A8] p-3 text-xs font-medium leading-snug shadow-[3px_3px_0_#17130E] sm:-right-6">
      <span class="tag block text-[10px] text-ink/60">Checked</span>Every price is copied from your CSV, word for word.
    </div>
    <div class="absolute -bottom-14 -left-3 w-52 -rotate-[3deg] border-[1.5px] border-ink bg-[#FFD9C7] p-3 text-xs font-medium leading-snug shadow-[3px_3px_0_#17130E] sm:-left-8">
      <span class="tag block text-[10px] text-ink/60">Asked you</span>Two phone numbers found. Which one is right?
    </div>
  </div>
</section>

{{-- WORKS FOR --}}
<section class="fade-up d2 mt-24 flex flex-wrap items-center gap-x-6 gap-y-2 border-y border-ink/15 py-5">
  <span class="tag text-ink/50">Made for</span>
  @foreach(['Salons','Cafes','Tutors','Clinics','Bakeries','Repair shops','Boutiques'] as $b)<span class="font-display text-lg font-semibold italic text-ink/80">{{ $b }}</span>@endforeach
</section>

{{-- HOW IT WORKS --}}
<section class="mt-20 grid gap-10 sm:grid-cols-3">
  @foreach([['1','Share','Name and city, plus anything else: social links, a Google listing, a PDF menu, photos, or just a paragraph of text.'],['2','Confirm','We show every fact we found next to the exact words it came from. You tick what is right.'],['3','Publish','AI writes the copy from your confirmed facts. Tweak any section, pick a colour, go live.']] as [$n,$t,$d])
  <div class="fade-up border-t-2 border-ink pt-5">
    <span class="font-display text-5xl font-bold text-accent">{{ $n }}</span>
    <h3 class="mt-3 font-display text-2xl font-bold">{{ $t }}</h3>
    <p class="mt-2 text-[15px] leading-relaxed text-ink/70">{{ $d }}</p>
  </div>
  @endforeach
</section>

{{-- THE ONE RULE --}}
<section id="rule" class="mt-24 rounded-3xl bg-ink px-6 py-12 text-paper sm:px-12 sm:py-14">
  <p class="tag text-accent">Our one rule</p>
  <h2 class="mt-3 max-w-2xl font-display text-4xl font-bold leading-tight sm:text-5xl">We never make things up. <em class="font-semibold text-paper/60">If we're not sure, we ask.</em></h2>
  <div class="mt-10 grid gap-px overflow-hidden rounded-2xl border border-paper/15 bg-paper/15 sm:grid-cols-3">
    @foreach([['Same name, different business?','We find every match and let you pick yours.'],['Two sources disagree?','Both versions are shown side by side. You choose.'],['Instagram blocks us?','We tell you, and you can paste the text instead.']] as [$q,$a])
    <div class="bg-ink p-6"><h3 class="font-display text-lg font-bold">{{ $q }}</h3><p class="mt-2 text-sm leading-relaxed text-paper/65">{{ $a }}</p></div>
    @endforeach
  </div>
</section>

{{-- FORM --}}
<section id="intake" class="mt-24 grid gap-10 lg:grid-cols-[280px_1fr]">
  <div class="lg:sticky lg:top-8 lg:self-start">
    <p class="tag text-accent">Let's begin</p>
    <h2 class="mt-2 font-display text-4xl font-bold leading-tight">Start your website</h2>
    <p class="mt-3 text-[15px] leading-relaxed text-ink/70">Only name and city are required. Everything else makes the site richer.</p>
    <div class="mt-6 border-t border-ink/15 pt-5">
      <p class="tag text-ink/50">No data handy?</p>
      <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" data-fill="salon" class="rounded-full border-[1.5px] border-ink bg-white px-3.5 py-1.5 text-sm font-semibold transition hover:bg-ink hover:text-paper">Salon</button>
        <button type="button" data-fill="cafe" class="rounded-full border-[1.5px] border-ink bg-white px-3.5 py-1.5 text-sm font-semibold transition hover:bg-ink hover:text-paper">Cafe</button>
        <button type="button" data-fill="tuition" class="rounded-full border-[1.5px] border-ink bg-white px-3.5 py-1.5 text-sm font-semibold transition hover:bg-ink hover:text-paper">Tuition centre</button>
      </div>
      <p class="mt-3 text-xs text-ink/50">Fills the form with a sample business. More in <code class="font-mono">sample-data/</code>.</p>
    </div>
  </div>

  <form id="intake-form" method="POST" action="{{ route('project.store') }}" enctype="multipart/form-data" data-busy="Reading your sources and searching the web..." class="card rounded-2xl p-6 sm:p-9">
    @csrf
    <fieldset>
      <legend class="tag !px-0 text-ink/50">01 &middot; The basics</legend>
      <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <label class="block"><span class="text-sm font-semibold">Business name <span class="text-accent">*</span></span><input id="f-name" name="name" value="{{ old('name') }}" required placeholder="Kulhad Chai House" class="inp mt-1.5"></label>
        <label class="block"><span class="text-sm font-semibold">City <span class="text-accent">*</span></span><input id="f-city" name="city" value="{{ old('city') }}" required placeholder="Pune" class="inp mt-1.5"></label>
      </div>
    </fieldset>

    <fieldset class="mt-8 border-t border-ink/10 pt-6">
      <legend class="tag !px-0 text-ink/50">02 &middot; Where you are online</legend>
      <label class="mt-3 block"><span class="text-sm font-semibold">Google Business / Maps link</span><input id="f-google" name="google_url" value="{{ old('google_url') }}" placeholder="https://maps.google.com/..." class="inp mt-1.5"></label>
      <label class="mt-4 block"><span class="text-sm font-semibold">Website or social links</span> <span class="text-xs text-ink/50">one per line</span>
        <textarea id="f-social" name="social" rows="2" placeholder="https://instagram.com/yourbusiness" class="inp mt-1.5">{{ old('social') }}</textarea></label>
    </fieldset>

    <fieldset class="mt-8 border-t border-ink/10 pt-6">
      <legend class="tag !px-0 text-ink/50">03 &middot; What you have</legend>
      <label id="drop" class="mt-3 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-ink/25 bg-cream/60 px-4 py-8 text-center transition hover:border-ink hover:bg-cream">
        <svg class="h-7 w-7 text-ink/70" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
        <span id="drop-text" class="mt-2 text-sm font-semibold">Drop files or click to upload</span>
        <span class="mt-1 text-xs text-ink/50">PDF menu, price list (CSV/TXT), photos &middot; up to 10 MB each</span>
        <input id="f-files" type="file" name="files[]" multiple accept=".pdf,.csv,.txt,.jpg,.jpeg,.png,.webp" class="sr-only">
      </label>
      <label class="mt-4 block"><span class="text-sm font-semibold">Anything else?</span> <span class="text-xs text-ink/50">bio, services, hours, prices, in your own words</span>
        <textarea id="f-notes" name="notes" rows="5" placeholder="Open every day 8am to 11pm. Call 98220 44556. Masala chai Rs 40..." class="inp mt-1.5">{{ old('notes') }}</textarea></label>
    </fieldset>

    <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-ink/10 pt-6">
      <span class="text-xs text-ink/50">Takes about a minute. You'll review everything before it goes live.</span>
      <button class="btn-accent rounded-xl px-7 py-3.5 font-display text-base font-bold">Build my website &#8594;</button>
    </div>
  </form>
</section>
@endsection

@section('scripts')
<script>
const SAMPLES = {
 salon: {name:'Sharma Salon', city:'Mumbai', google:'', social:'https://instagram.com/sharmasalon_mumbai', notes:`Sharma Salon, Andheri West, Mumbai. Open Mon-Sat 10am to 8pm. Call us on 98200 11111 or 98200 22222 (WhatsApp). Haircut Rs 300, Beard trim Rs 150, Bridal makeup from Rs 5000. Family run salon since 2009.`},
 cafe: {name:'Kulhad Chai House', city:'Pune', google:'', social:'https://instagram.com/kulhadchaihouse', notes:`Kulhad Chai House, FC Road, Pune. Open daily 8am to 11pm. Call 98220 44556. We serve masala chai, cutting chai, bun maska and maggi. Also email us at hello@kulhadchai.example for bulk orders. Two branches: FC Road and Kothrud.`},
 tuition: {name:'Little Scholars Tuition Centre', city:'Delhi', google:'', social:'https://facebook.com/littlescholarsdelhi', notes:`Little Scholars Tuition Centre, Rohini, Delhi. Classes for Class 6 to 10, Maths and Science. Fees Rs 1500 per month. Timings Mon to Sat 4pm to 8pm. Call 98110 22334 (office). Small batches, weekly tests.`}
};
const $ = id => document.getElementById(id);
document.querySelectorAll('[data-fill]').forEach(b=>b.addEventListener('click',()=>{const s=SAMPLES[b.dataset.fill];$('f-name').value=s.name;$('f-city').value=s.city;$('f-google').value=s.google;$('f-social').value=s.social;$('f-notes').value=s.notes;$('intake-form').scrollIntoView({behavior:'smooth',block:'start'});}));
const files=$('f-files'), drop=$('drop');
const showFiles=()=>{const n=files.files.length;$('drop-text').textContent=n?`${n} file${n>1?'s':''} selected: ${[...files.files].map(f=>f.name).join(', ')}`:'Drop files or click to upload';};
files.addEventListener('change',showFiles);
['dragover','dragenter'].forEach(e=>drop.addEventListener(e,ev=>{ev.preventDefault();drop.classList.add('!border-ink','!bg-cream');}));
['dragleave','drop'].forEach(e=>drop.addEventListener(e,()=>drop.classList.remove('!border-ink','!bg-cream')));
drop.addEventListener('drop',ev=>{ev.preventDefault();files.files=ev.dataTransfer.files;showFiles();});
</script>
@endsection
